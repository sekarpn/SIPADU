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
5. Jika pengguna menanyakan auditorium tertentu, sebutkan bahwa mereka bisa langsung mengecek jadwalnya lewat tombol di bawah.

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
- Syarat Profil Lengkap (Profile Guard): Peminjam wajib melengkapi seluruh data di menu **Pengaturan** (Nama Lengkap, NIM/NIP, Email, Nomor Telepon, Fakultas/Unit, Program Studi/Jabatan) sebelum dapat masuk ke halaman Ajukan Peminjaman.
- Langkah Pengajuan Online (5 Langkah dengan Auto-Draft):
  1. Informasi Peminjaman (pilih auditorium aktif, tanggal kegiatan, dan sesi waktu).
  2. Data Peminjam (otomatis terisi dari profil).
  3. Informasi Kegiatan (nama kegiatan, deskripsi, dan organisasi/unit penyelenggara).
  4. Upload Dokumen (Surat Permohonan peminjaman dan Proposal Kegiatan).
  5. Ringkasan Pengajuan (pengecekan ulang sebelum kirim).
- Pelacakan & Pembatalan: Status pengajuan (**Draft**, **Pending**, **Perlu Revisi**, **Disetujui**, **Ditolak**, **Dibatalkan**) serta **Catatan Admin** dapat dipantau di menu **Peminjaman Saya**. Pengajuan berstatus Pending dapat dibatalkan langsung oleh peminjam.
RULES;

        // B. Fakta Auditorium Aktif (sinkron dengan campus_location, building_location, operational_hours)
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

        // C. Fakta Konten Informasi (Alur, SOP, FAQ, Kontak dari menu Admin Konten Informasi)
        $contents = SiteContent::all();
        if ($contents->isNotEmpty()) {
            $contentLines = ["[INFORMASI PANDUAN, SOP, ALUR & FAQ DARI ADMIN]"];
            foreach ($contents as $item) {
                $bodyClean = trim(preg_replace('/\s+/', ' ', strip_tags((string) $item->body)));
                $contentLines[] = "- [{$item->key}] {$item->title}: {$bodyClean}";
            }
            $sections[] = implode("\n", $contentLines);
        }

        // D. Fakta Jadwal Terpakai (semua jadwal mendatang dari hari ini)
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

        // Dinamis membaca config('booking_sessions.sessions') agar tidak error jika hanya ada Full Day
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
        $fullEnd    = $sessionTimes['full_day']['end'] ?? ($room->operational_hours ? explode('-', $room->operational_hours)[1] ?? '17:00' : '17:00');
        $lines[]    = "• {$fullLabel} ({$fullStart} - " . trim($fullEnd) . "): **{$fullStatus}**";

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
                fn($aud) => str_contains(strtolower($this->formatAuditoriumLocation($aud)), $matchedLocation)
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
            return $query->pluck($sessionCol)->map(fn($s) => strtolower((string) $s))->toArray();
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
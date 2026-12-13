<?php

namespace App\Http\Controllers;

use App\Models\Auditorium;
use App\Models\Booking;
use App\Models\BookingDraft;
use App\Models\BookingHistory;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    private const TEMPLATE_SURAT_URL = 'https://docs.google.com/document/d/16iRJXhMFEUNlwXjZ417tB1h7EGl6KCp3GBWgR7t_7Ts/edit?usp=sharing';

    private const DRAFT_TTL_DAYS = 7;

    /** Batas ukuran PDF (KB). File besar dikirim bertahap (lihat App\Support\ChunkedUpload). */
    private const MAX_PDF_KB = \App\Support\ChunkedUpload::MAX_FILE_KB;

    private const NOTE_PENDING   = '[Pengajuan menunggu verifikasi admin]';
    private const NOTE_APPROVED  = '[Pengajuan disetujui admin]';
    private const NOTE_REJECTED  = '[Pengajuan ditolak admin]';
    private const NOTE_CONFLICT  = '[Pengajuan ditolak otomatis karena bentrok]';
    private const NOTE_REVISION  = '[Pengajuan perlu revisi]';
    private const NOTE_RESUBMIT  = '[Revisi pengajuan dikirim peminjam]';
    private const NOTE_CANCELLED = '[Pengajuan dibatalkan peminjam]';

    private function isEmployeeUser(User $user): bool
    {
        return in_array(mb_strtolower(trim((string) $user->role)), ['pegawai', 'dosen', 'tendik', 'dosen & tendik'], true);
    }

    private function routePrefixForUser(User $user): string
    {
        return $this->isEmployeeUser($user) ? 'pegawai' : 'borrower';
    }

    private function getMinimumBookingDate(): Carbon
    {
        return Carbon::now('Asia/Jakarta')->startOfDay()->addDays(7);
    }

    private function hasSubmissionCodeColumn(): bool
    {
        static $hasCol = null;
        if ($hasCol === null) {
            $hasCol = Schema::hasColumn('bookings', 'submission_code');
        }

        return $hasCol;
    }

    private function buildSubmissionCode(int $sequenceNumber): string
    {
        return 'SPD-' . str_pad((string) max(1, $sequenceNumber), 4, '0', STR_PAD_LEFT);
    }

    private function buildDraftCode(int $sequenceNumber): string
    {
        return 'DRAFT-' . str_pad((string) max(1, $sequenceNumber), 4, '0', STR_PAD_LEFT);
    }

    private function extractDraftSequence(array $payload): int
    {
        if (!empty($payload['draft_number']) && is_numeric($payload['draft_number'])) {
            $num = (int) $payload['draft_number'];
            if ($num > 0) {
                return $num;
            }
        }

        $code = trim((string) ($payload['draft_code'] ?? ''));
        if ($code !== '' && preg_match('/^DRAFT-(\d+)$/i', $code, $m)) {
            $num = (int) $m[1];
            if ($num > 0) {
                return $num;
            }
        }

        return 0;
    }

    private function resolveNextDraftSequence(int $userId, ?string $excludeDraftKey = null): int
    {
        $maxSeq = 0;

        $records = BookingDraft::where('user_id', $userId)->get();
        foreach ($records as $rec) {
            if ($excludeDraftKey !== null && $rec->draft_key === $excludeDraftKey) {
                continue;
            }
            $payload = is_array($rec->payload) ? $rec->payload : [];
            $seq = $this->extractDraftSequence($payload);
            if ($seq > $maxSeq) {
                $maxSeq = $seq;
            }
        }

        return $maxSeq + 1;
    }

    /**
     * Tabel booking_drafts dibuat oleh migration terbaru. Jika database belum dimigrasi,
     * fitur draft dilewati supaya halaman ajukan dan proses pengajuan tetap berjalan.
     */
    private function draftsAvailable(): bool
    {
        static $available = null;

        if ($available === null) {
            try {
                $available = Schema::hasTable('booking_drafts');
            } catch (\Throwable $e) {
                report($e);
                $available = false;
            }

            if (!$available) {
                report(new \RuntimeException('Tabel booking_drafts belum ada. Jalankan: php artisan migrate --force'));
            }
        }

        return $available;
    }

    /* ===== File PDF pada draft (surat & proposal) ===== */

    private function draftFileDir(int $userId, string $draftKey): string
    {
        return 'draft-files/' . $userId . '/' . sha1($draftKey);
    }

    private function deleteDraftFiles(int $userId, string $draftKey): void
    {
        try {
            Storage::disk(\App\Support\Media::documentsDisk())->deleteDirectory($this->draftFileDir($userId, $draftKey));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Path file draft yang masih ada di penyimpanan, atau null. */
    private function existingDraftFilePath(?BookingDraft $draft, string $kind): ?string
    {
        if (!$draft || !in_array($kind, ['surat', 'proposal'], true)) {
            return null;
        }

        $payload = is_array($draft->payload) ? $draft->payload : [];
        $path = trim((string) ($payload[$kind . '_path'] ?? ''));
        if ($path === '' || !str_starts_with($path, 'draft-files/' . $draft->user_id . '/')) {
            return null;
        }

        try {
            return Storage::disk(\App\Support\Media::documentsDisk())->exists($path) ? $path : null;
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    /** Pesan validasi untuk file PDF surat & proposal. */
    private function pdfValidationMessages(): array
    {
        $msgs = [];
        foreach (['surat' => 'Surat Peminjaman', 'proposal' => 'Proposal Kegiatan', 'file' => 'Berkas'] as $field => $label) {
            $msgs["{$field}.max"] = "Ukuran {$label} melebihi batas maksimal 5 MB. Silakan pilih file yang lebih kecil.";
            $msgs["{$field}.uploaded"] = "{$label} gagal diunggah karena ukurannya melebihi batas maksimal 5 MB.";
            $msgs["{$field}.mimes"] = "{$label} harus berformat PDF (.pdf).";
            $msgs["{$field}.required"] = "{$label} wajib diunggah.";
        }

        return $msgs;
    }

    /**
     * Simpan satu file PDF ke draft. Dipakai oleh upload draft (AJAX) dan oleh store()
     * untuk menyelamatkan file yang valid ketika file lainnya gagal validasi.
     */
    private function storeFileInDraft(User $user, string $draftKey, string $kind, \Illuminate\Http\UploadedFile $file): bool
    {
        $diskName = \App\Support\Media::documentsDisk();

        try {
            $newPath = $file->storeAs(
                $this->draftFileDir($user->id, $draftKey),
                $kind . '-' . Str::random(16) . '.pdf',
                $diskName
            );

            if (!$newPath) {
                return false;
            }
        } catch (\Throwable $e) {
            report($e);
            return false;
        }

        $oldPath = null;
        $originalName = $file->getClientOriginalName();
        $size = (int) $file->getSize();

        DB::transaction(function () use ($user, $draftKey, $kind, $newPath, $originalName, $size, &$oldPath) {
            $draft = BookingDraft::where('user_id', $user->id)
                ->where('draft_key', $draftKey)
                ->lockForUpdate()
                ->first();

            if (!$draft) {
                $draft = new BookingDraft(['user_id' => $user->id, 'draft_key' => $draftKey]);
            }

            $payload = is_array($draft->payload) ? $draft->payload : [];
            $oldPath = $payload[$kind . '_path'] ?? null;

            $seq = $this->extractDraftSequence($payload);
            if ($seq <= 0) {
                $seq = $this->resolveNextDraftSequence($user->id, $draftKey);
            }

            $payload['draft_number'] = $seq;
            $payload['draft_code'] = !empty($payload['draft_code']) ? (string) $payload['draft_code'] : $this->buildDraftCode($seq);
            $payload[$kind . '_path'] = $newPath;
            $payload[$kind . '_name'] = $originalName;
            $payload[$kind . '_size'] = $size;

            $draft->payload = $payload;
            $draft->save();
        });

        if ($oldPath && $oldPath !== $newPath && str_starts_with((string) $oldPath, 'draft-files/' . $user->id . '/')) {
            try {
                Storage::disk($diskName)->delete($oldPath);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return true;
    }

    public function deleteDraftFileKind(Request $r, string $draftKey, string $kind): JsonResponse
    {
        abort_unless(in_array($kind, ['surat', 'proposal'], true), 404);

        if (!$this->draftsAvailable()) {
            return response()->json(['ok' => true]);
        }

        /** @var User $user */
        $user = $r->user();

        DB::transaction(function () use ($user, $draftKey, $kind) {
            $draft = BookingDraft::where('user_id', $user->id)
                ->where('draft_key', $draftKey)
                ->lockForUpdate()
                ->first();

            if (!$draft) {
                return;
            }

            $payload = is_array($draft->payload) ? $draft->payload : [];
            $path = (string) ($payload[$kind . '_path'] ?? '');

            unset($payload[$kind . '_path'], $payload[$kind . '_name'], $payload[$kind . '_size']);
            $draft->payload = $payload;
            $draft->save();

            if ($path !== '' && str_starts_with($path, 'draft-files/' . $user->id . '/')) {
                try {
                    Storage::disk(\App\Support\Media::documentsDisk())->delete($path);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });

        return response()->json(['ok' => true]);
    }

    public function uploadDraftFile(Request $r): JsonResponse
    {
        if (!$this->draftsAvailable()) {
            return response()->json(['ok' => false, 'message' => 'Fitur draft belum tersedia.'], 503);
        }

        /** @var User $user */
        $user = $r->user();

        $validator = \Illuminate\Support\Facades\Validator::make($r->all(), [
            'draft_key' => 'required|string|max:100',
            'kind' => 'required|in:surat,proposal',
            'file' => 'required|file|mimes:pdf|max:' . self::MAX_PDF_KB,
        ], $this->pdfValidationMessages());

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $data = $validator->validated();
        $kind = $data['kind'];
        $draftKey = trim($data['draft_key']);
        $file = $r->file('file');
        $originalName = $file->getClientOriginalName();

        if (!$this->storeFileInDraft($user, $draftKey, $kind, $file)) {
            return response()->json([
                'ok' => false,
                'message' => 'File gagal disimpan ke penyimpanan. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'kind' => $kind,
            'name' => $originalName,
        ]);
    }

    public function showDraftFile(Request $r, string $draftKey, string $kind)
    {
        abort_unless(in_array($kind, ['surat', 'proposal'], true), 404);
        abort_unless($this->draftsAvailable(), 404);

        $draft = BookingDraft::where('user_id', $r->user()->id)->where('draft_key', $draftKey)->first();
        $path = $this->existingDraftFilePath($draft, $kind);
        abort_unless($path, 404);

        $payload = is_array($draft->payload) ? $draft->payload : [];
        $name = trim((string) ($payload[$kind . '_name'] ?? '')) ?: ($kind . '.pdf');
        $safeName = str_replace(['"', "\r", "\n"], '', $name);

        try {
            /** @var FilesystemAdapter $disk */
            $disk = Storage::disk(\App\Support\Media::documentsDisk());

            return $disk->response($path, $safeName, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            ]);
        } catch (\Throwable $e) {
            report($e);
            abort(404);
        }
    }

    private function purgeExpiredDrafts(int $userId): array
    {
        if (!$this->draftsAvailable()) {
            return [];
        }

        $cutoff = Carbon::now('Asia/Jakarta')->subDays(self::DRAFT_TTL_DAYS);

        $expired = BookingDraft::where('user_id', $userId)
            ->where('updated_at', '<', $cutoff)
            ->get();

        foreach ($expired as $expiredDraft) {
            $this->deleteDraftFiles($userId, (string) $expiredDraft->draft_key);
            $expiredDraft->delete();
        }

        $records = BookingDraft::where('user_id', $userId)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $drafts = [];
        foreach ($records as $record) {
            $payload = is_array($record->payload) ? $record->payload : [];
            $seq = $this->extractDraftSequence($payload);
            if ($seq <= 0) {
                $seq = $this->resolveNextDraftSequence($userId, $record->draft_key);
                $payload['draft_number'] = $seq;
                $payload['draft_code'] = $this->buildDraftCode($seq);
                $record->update(['payload' => $payload]);
            }

            $draftCode = !empty($payload['draft_code'])
                ? (string) $payload['draft_code']
                : $this->buildDraftCode($seq);

            $payload['id'] = $record->draft_key;
            $payload['draft_number'] = $seq;
            $payload['draft_code'] = $draftCode;
            $payload['created_at'] = $record->created_at?->toIso8601String();
            $payload['updated_at'] = $record->updated_at?->toIso8601String();
            $drafts[$record->draft_key] = $payload;
        }

        uasort($drafts, function (array $a, array $b): int {
            return ((int) ($a['draft_number'] ?? 0)) <=> ((int) ($b['draft_number'] ?? 0));
        });

        return $drafts;
    }

    private function formatBookingCode(Booking $booking): string
    {
        if (!empty($booking->submission_code)) {
            return (string) $booking->submission_code;
        }

        return $this->buildSubmissionCode((int) $booking->id);
    }

    private function formatDecisionBracketNote(string $status, ?string $rawNote, bool $isConflict = false): string
    {
        $tag = match (true) {
            $isConflict              => self::NOTE_CONFLICT,
            $status === 'Disetujui'  => self::NOTE_APPROVED,
            $status === 'Ditolak'    => self::NOTE_REJECTED,
            $status === 'Perlu Revisi' => self::NOTE_REVISION,
            $status === 'Dibatalkan' => self::NOTE_CANCELLED,
            $status === 'Pending'    => self::NOTE_PENDING,
            default                  => "[{$status}]",
        };

        $clean = trim((string) $rawNote);
        if ($clean === '') {
            return $tag;
        }

        $clean = preg_replace('/^\[[^\]]+\]\s*/u', '', $clean);
        $clean = preg_replace('/^(Alasan|Catatan)\s*:\s*/iu', '', trim((string) $clean));
        $clean = trim((string) $clean);

        if ($clean === '' || mb_strtolower(trim($clean, '.')) === mb_strtolower(trim($tag, '[]'))) {
            return $tag;
        }

        return "{$tag} {$clean}";
    }

    private function appendAdminNote(?string $existingNote, string $newEntry): string
    {
        $existing = trim((string) $existingNote);
        if ($existing === '') {
            return $newEntry;
        }

        $parts = preg_split("/\r\n\r\n|\n\n/", $existing) ?: [];
        $lastPart = trim((string) end($parts));
        if ($lastPart === $newEntry) {
            return $existing;
        }

        return $existing . "\n\n" . $newEntry;
    }

    private function applyUniversalSearch(Builder $query, string $rawTerm): Builder
    {
        $term = trim($rawTerm);
        if ($term === '') {
            return $query;
        }

        $numericId = null;
        if (preg_match('/^(?:#?spd[-_\s]*)?0*(\d+)$/i', $term, $matches)) {
            $numericId = (int) $matches[1];
        }

        $hasSubCode = $this->hasSubmissionCodeColumn();
        $isPgsql = $query->getModel()->getConnection()->getDriverName() === 'pgsql';
        $idAsText = $isPgsql ? 'CAST(id AS TEXT)' : 'CAST(id AS CHAR(20))';
        // Kolom DATE tidak bisa di-LIKE langsung di PostgreSQL ("booking_date"::date like ...), jadi di-cast ke teks dulu.
        $dateAsText = $isPgsql ? 'CAST(booking_date AS TEXT)' : 'CAST(booking_date AS CHAR(20))';

        return $query->where(function (Builder $q) use ($term, $numericId, $hasSubCode, $idAsText, $dateAsText) {
            if ($numericId !== null) {
                $q->orWhere('id', $numericId);
            }

            if ($hasSubCode) {
                $q->orWhere('submission_code', 'like', "%{$term}%");
            }

            // LPAD di PostgreSQL hanya menerima text, jadi kolom id harus di-cast dulu (MySQL memakai CHAR).

            $q->orWhereRaw("CONCAT('SPD-', LPAD({$idAsText}, 4, '0')) LIKE ?", ["%{$term}%"])
                ->orWhereRaw("CONCAT('SPD-', id) LIKE ?", ["%{$term}%"])
                ->orWhere('event_name', 'like', "%{$term}%")
                ->orWhere('event_description', 'like', "%{$term}%")
                ->orWhere('organization', 'like', "%{$term}%")
                ->orWhere('surat_number', 'like', "%{$term}%")
                ->orWhere('status', 'like', "%{$term}%")
                ->orWhere('applicant_identifier', 'like', "%{$term}%")
                ->orWhere('applicant_faculty', 'like', "%{$term}%")
                ->orWhere('applicant_program', 'like', "%{$term}%")
                ->orWhere('applicant_unit', 'like', "%{$term}%")
                ->orWhere('applicant_position', 'like', "%{$term}%")
                ->orWhere('admin_note', 'like', "%{$term}%")
                ->orWhereRaw("{$dateAsText} LIKE ?", ["%{$term}%"])
                ->orWhereHas('user', function (Builder $user) use ($term) {
                    $user->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('nim_nip', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                })
                ->orWhereHas('auditorium', function (Builder $aud) use ($term) {
                    $aud->where('name', 'like', "%{$term}%")
                        ->orWhere('lokasi_kampus', 'like', "%{$term}%")
                        ->orWhere('lokasi_gedung', 'like', "%{$term}%")
                        ->orWhere('location', 'like', "%{$term}%");
                });
        });
    }

    private function applyReportFilters(Builder $query, Request $request): Builder
    {
        $query->where('status', '!=', 'Pending');

        if ($request->filled('booking_id')) {
            $query->where('id', (int) $request->booking_id);
        }

        if ($request->filled('q')) {
            $this->applyUniversalSearch($query, (string) $request->q);
        }

        if ($request->filled('status') && $request->status !== 'Pending') {
            $query->where('status', $request->status);
        }

        if ($request->filled('auditorium')) {
            $query->where('auditorium_id', (int) $request->auditorium);
        }

        if ($request->filled('date')) {
            $query->whereDate('booking_date', $request->date);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('booking_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('booking_date', '<=', $request->end_date);
        }

        return $query;
    }

    public function index(Request $r)
    {
        /** @var User $user */
        $user = $r->user();

        Booking::cancelExpiredPendingBookings();
        $draftMap = $this->purgeExpiredDrafts($user->id);
        $serverDrafts = array_values($draftMap);

        $allUserBookings = Booking::with([
            'auditorium',
            'histories' => fn($q) => $q->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
        ])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $isEmployee = $this->isEmployeeUser($user);
        $view = $isEmployee ? 'pegawai.bookings' : 'borrower.bookings';

        return view($view, compact('allUserBookings', 'serverDrafts', 'isEmployee'));
    }

    private function profileIsComplete(User $user): bool
    {
        return $user->hasCompleteProfile();
    }

    private function redirectToIncompleteProfile(User $user): RedirectResponse
    {
        $route = $this->routePrefixForUser($user) . '.profile';

        return redirect()
            ->route($route)
            ->with('profile_incomplete', 'Lengkapi data profil terlebih dahulu sebelum mengajukan peminjaman.');
    }

    public function create(Request $r)
    {
        /** @var User $user */
        $user = $r->user();
        $isEmployee = $this->isEmployeeUser($user);
        $prefix = $this->routePrefixForUser($user);

        $profileComplete = $this->profileIsComplete($user);
        $auditoriums = Auditorium::where('is_active', true)->orderBy('name')->get();
        $selected = $r->query('auditorium') ?? $r->query('auditorium_id');

        $requestedAuditorium = null;
        if ($selected) {
            $requestedAuditorium = Auditorium::find($selected);
            if ($requestedAuditorium && !$requestedAuditorium->is_active) {
                $reason = trim((string) ($requestedAuditorium->deactivation_reason ?? ''));
                $reasonText = $reason !== '' ? " Keterangan: {$reason}" : '';

                return redirect()
                    ->route("{$prefix}.dashboard")
                    ->with('error', "Auditorium {$requestedAuditorium->name} sedang dinonaktifkan dan tidak dapat diajukan.{$reasonText}");
            }
        }

        $minBookingCarbon = $this->getMinimumBookingDate();
        $minBookingDate = $minBookingCarbon->toDateString();
        $minBookingDateFormatted = $minBookingCarbon->translatedFormat('d F Y');

        $serverDrafts = $this->purgeExpiredDrafts($user->id);
        $draftId = trim((string) $r->query('draft_id', ''));
        $activeDraft = ($draftId !== '' && isset($serverDrafts[$draftId])) ? $serverDrafts[$draftId] : null;

        if ($activeDraft === null) {
            $draftId = '';
        }

        if (is_array($activeDraft) && !empty($activeDraft['booking_date']) && $activeDraft['booking_date'] < $minBookingDate) {
            $activeDraft['booking_date'] = '';
        }

        $view = $isEmployee ? 'pegawai.booking-form' : 'borrower.booking-form';
        $studentOrganizations = config('organization.student_organizations', []);
        $employeeUnits = config('organization.employee_units', []);
        $positions = config('organization.positions', []);

        return view($view, compact(
            'auditoriums',
            'selected',
            'profileComplete',
            'isEmployee',
            'studentOrganizations',
            'employeeUnits',
            'positions',
            'activeDraft',
            'draftId',
            'minBookingDate',
            'minBookingDateFormatted'
        ));
    }

    public function edit(Request $r, Booking $booking)
    {
        /** @var User $user */
        $user = $r->user();

        abort_unless((int) $booking->user_id === (int) $user->id, 403);

        $isEmployee = $this->isEmployeeUser($user);
        $bookingsRoute = $this->routePrefixForUser($user) . '.bookings';

        if ($booking->status !== 'Perlu Revisi') {
            return redirect()
                ->route($bookingsRoute)
                ->with('warning', 'Hanya pengajuan dengan status Perlu Revisi yang dapat diedit.');
        }

        if (!$this->profileIsComplete($user)) {
            return $this->redirectToIncompleteProfile($user);
        }

        $booking->load([
            'auditorium',
            'histories' => fn($q) => $q->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
        ]);

        $profileComplete = true;
        $auditoriums = Auditorium::where(function (Builder $q) use ($booking) {
            $q->where('is_active', true)
                ->orWhere('id', $booking->auditorium_id);
        })->orderBy('name')->get();

        $selected = $booking->auditorium_id;

        $minBookingCarbon = $this->getMinimumBookingDate();
        $minBookingDate = $minBookingCarbon->toDateString();
        $minBookingDateFormatted = $minBookingCarbon->translatedFormat('d F Y');

        $activeDraft = null;
        $draftId = '';
        $studentOrganizations = config('organization.student_organizations', []);
        $employeeUnits = config('organization.employee_units', []);
        $positions = config('organization.positions', []);
        $bookingCode = $this->formatBookingCode($booking);

        $view = $isEmployee ? 'pegawai.booking-form' : 'borrower.booking-form';

        return view($view, compact(
            'booking',
            'bookingCode',
            'auditoriums',
            'selected',
            'profileComplete',
            'isEmployee',
            'studentOrganizations',
            'employeeUnits',
            'positions',
            'activeDraft',
            'draftId',
            'minBookingDate',
            'minBookingDateFormatted'
        ));
    }

    public function update(Request $r, Booking $booking)
    {
        /** @var User $user */
        $user = $r->user();

        abort_unless((int) $booking->user_id === (int) $user->id, 403);

        $bookingsRoute = $this->routePrefixForUser($user) . '.bookings';

        if ($booking->status !== 'Perlu Revisi') {
            return redirect()
                ->route($bookingsRoute)
                ->with('warning', 'Pengajuan ini sudah berstatus ' . $booking->status . ' dan tidak dapat direvisi.');
        }

        if (!$this->profileIsComplete($user)) {
            return $this->redirectToIncompleteProfile($user);
        }

        $minimumDate = $this->getMinimumBookingDate();
        $minDateString = $minimumDate->toDateString();

        $suratRule = filled($booking->surat_path)
            ? 'nullable|file|mimes:pdf|max:' . self::MAX_PDF_KB
            : 'required|file|mimes:pdf|max:' . self::MAX_PDF_KB;

        $proposalRule = filled($booking->proposal_path)
            ? 'nullable|file|mimes:pdf|max:' . self::MAX_PDF_KB
            : 'required|file|mimes:pdf|max:' . self::MAX_PDF_KB;

        $data = $r->validate([
            'auditorium_id' => 'required|exists:auditoriums,id',
            'event_name' => 'required|string|max:255',
            'event_description' => 'nullable|string',
            'organization' => 'required|string|max:255',
            'surat_number' => 'required|string|max:100',
            'surat_date' => 'required|date',
            'booking_date' => ['required', 'date', 'after_or_equal:' . $minDateString],
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'surat' => $suratRule,
            'proposal' => $proposalRule,
        ], array_merge($this->pdfValidationMessages(), [
            'booking_date.after_or_equal' => 'Tanggal kegiatan tidak memenuhi kriteria H-7. Pengajuan wajib dilakukan minimal 7 hari sebelum tanggal kegiatan.',
        ]));

        $requestedBookingDate = Carbon::parse($data['booking_date'], 'Asia/Jakarta')->startOfDay();
        if ($requestedBookingDate->lt($minimumDate)) {
            return back()->withInput()->withErrors([
                'booking_date' => 'Tanggal kegiatan tidak memenuhi kriteria H-7. Pengajuan wajib dilakukan minimal 7 hari sebelum tanggal kegiatan.',
            ]);
        }

        $sessionMatches = collect(config('booking_sessions.sessions', []))->contains(function (array $session) use ($data) {
            return ($session['start'] ?? '') === $data['start_time']
                && ($session['end'] ?? '') === $data['end_time'];
        });

        if (!$sessionMatches) {
            return back()->withInput()->withErrors([
                'start_time' => 'Sesi peminjaman tidak valid. Silakan pilih salah satu sesi yang tersedia.',
            ]);
        }

        $auditorium = Auditorium::findOrFail($data['auditorium_id']);
        if (!$auditorium->is_active) {
            $reason = trim((string) ($auditorium->deactivation_reason ?? ''));
            $reasonText = $reason !== '' ? " ({$reason})" : '';

            return back()->withInput()->withErrors([
                'auditorium_id' => "Auditorium {$auditorium->name} sedang dinonaktifkan dan tidak dapat dipinjam{$reasonText}.",
            ]);
        }

        $approvedConflict = Booking::where('id', '!=', $booking->id)
            ->where('auditorium_id', $data['auditorium_id'])
            ->whereDate('booking_date', $requestedBookingDate->toDateString())
            ->where('status', 'Disetujui')
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();

        if ($approvedConflict) {
            return back()->withInput()->withErrors([
                'start_time' => 'Jadwal bertabrakan dengan peminjaman yang sudah disetujui. Silakan pilih sesi lain.',
            ]);
        }

        $duplicatePending = Booking::where('id', '!=', $booking->id)
            ->where('user_id', $user->id)
            ->where('auditorium_id', $data['auditorium_id'])
            ->whereDate('booking_date', $requestedBookingDate->toDateString())
            ->where('status', 'Pending')
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();

        if ($duplicatePending) {
            return back()->withInput()->withErrors([
                'start_time' => 'Anda sudah memiliki pengajuan Pending pada auditorium, tanggal, dan sesi yang sama.',
            ]);
        }

        $newSuratPath = null;
        $newProposalPath = null;
        $oldSuratPath = $booking->surat_path;
        $oldProposalPath = $booking->proposal_path;

        try {
            if ($r->hasFile('surat')) {
                $newSuratPath = $r->file('surat')->store('surat-peminjaman', \App\Support\Media::documentsDisk());
            }

            if ($r->hasFile('proposal')) {
                $newProposalPath = $r->file('proposal')->store('proposal-kegiatan', \App\Support\Media::documentsDisk());
            }
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors([
                'surat' => 'Berkas gagal diunggah ke penyimpanan. Silakan coba lagi beberapa saat atau hubungi admin.',
            ]);
        }

        unset($data['surat'], $data['proposal']);

        $data['booking_date'] = $requestedBookingDate->toDateString();
        $data['surat_number'] = trim($data['surat_number']);
        $data['surat_path'] = $newSuratPath ?? $oldSuratPath;
        $data['proposal_path'] = $newProposalPath ?? $oldProposalPath;
        $data['applicant_role'] = $user->role;
        $data['applicant_identifier'] = $user->nim_nip;
        $data['applicant_faculty'] = $user->faculty;
        $data['applicant_program'] = $user->study_program;
        $data['applicant_unit'] = $user->employee_unit;
        $data['applicant_position'] = $user->position;
        $data['status'] = 'Pending';

        $resubmitNote = self::NOTE_RESUBMIT;
        $notEditable = false;

        try {
            DB::transaction(function () use ($booking, $data, $resubmitNote, &$notEditable) {
                $target = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($target->status !== 'Perlu Revisi') {
                    $notEditable = true;
                    return;
                }

                $oldStatus = $target->status;
                $data['admin_note'] = $this->appendAdminNote($target->admin_note, $resubmitNote);

                $target->update($data);

                BookingHistory::create([
                    'booking_id' => $target->id,
                    'admin_id' => null,
                    'from_status' => $oldStatus,
                    'to_status' => 'Pending',
                    'note' => $resubmitNote,
                ]);
            });
        } catch (\Throwable $e) {
            if ($newSuratPath) {
                Storage::disk(\App\Support\Media::documentsDisk())->delete($newSuratPath);
            }
            if ($newProposalPath) {
                Storage::disk(\App\Support\Media::documentsDisk())->delete($newProposalPath);
            }
            throw $e;
        }

        if ($notEditable) {
            if ($newSuratPath) {
                Storage::disk(\App\Support\Media::documentsDisk())->delete($newSuratPath);
            }
            if ($newProposalPath) {
                Storage::disk(\App\Support\Media::documentsDisk())->delete($newProposalPath);
            }

            return redirect()
                ->route($bookingsRoute)
                ->with('warning', 'Status pengajuan telah berubah dan tidak dapat diperbarui.');
        }

        if ($newSuratPath && $oldSuratPath && $oldSuratPath !== $newSuratPath) {
            Storage::disk(\App\Support\Media::documentsDisk())->delete($oldSuratPath);
        }
        if ($newProposalPath && $oldProposalPath && $oldProposalPath !== $newProposalPath) {
            Storage::disk(\App\Support\Media::documentsDisk())->delete($oldProposalPath);
        }

        return redirect()
            ->route($bookingsRoute)
            ->with('success', 'Revisi pengajuan berhasil dikirim dan menunggu verifikasi ulang dari admin.');
    }

    public function saveDraft(Request $r): JsonResponse
    {
        if (!$this->draftsAvailable()) {
            return response()->json([
                'ok' => false,
                'message' => 'Fitur draft belum tersedia karena database belum diperbarui. Hubungi admin.',
            ], 503);
        }

        /** @var User $user */
        $user = $r->user();

        $this->purgeExpiredDrafts($user->id);

        $draftId = trim((string) ($r->input('draft_key') ?? $r->input('id') ?? ''));
        if ($draftId === '') {
            $draftId = 'draft_' . Carbon::now('Asia/Jakarta')->valueOf() . '_' . random_int(100, 999);
        }

        $minBookingDate = $this->getMinimumBookingDate()->toDateString();
        $allowedFields = [
            'auditorium_id',
            'auditorium_name',
            'event_name',
            'event_description',
            'organization',
            'surat_number',
            'surat_date',
            'booking_date',
            'start_time',
            'end_time',
            'step',
        ];

        $payload = [];
        $hasValue = false;
        foreach ($allowedFields as $field) {
            $val = trim((string) $r->input($field, ''));
            if ($field === 'booking_date' && $val !== '' && $val < $minBookingDate) {
                $val = '';
            }
            if ($field === 'step') {
                $val = (string) max(1, min(5, (int) $val));
            }
            $payload[$field] = $val;
            if (!in_array($field, ['auditorium_name', 'step'], true) && $val !== '') {
                $hasValue = true;
            }
        }

        if (!$hasValue) {
            return response()->json(['ok' => true, 'draft' => null]);
        }

        /** @var BookingDraft|null $draft */
        $draft = null;

        DB::transaction(function () use ($r, $user, $draftId, $payload, &$draft) {
            $draft = BookingDraft::where('user_id', $user->id)
                ->where('draft_key', $draftId)
                ->lockForUpdate()
                ->first();

            if (!$draft) {
                $draft = new BookingDraft([
                    'user_id' => $user->id,
                    'draft_key' => $draftId,
                ]);
            }

            $existingPayload = is_array($draft->payload) ? $draft->payload : [];
            $existingSeq = $this->extractDraftSequence($existingPayload);

            $requestedSeq = 0;
            if ($r->filled('draft_number') && is_numeric($r->input('draft_number'))) {
                $requestedSeq = max(0, (int) $r->input('draft_number'));
            } elseif ($r->filled('draft_code') && preg_match('/^DRAFT-(\d+)$/i', trim((string) $r->input('draft_code')), $m)) {
                $requestedSeq = max(0, (int) $m[1]);
            }

            $finalSeq = $existingSeq > 0
                ? $existingSeq
                : ($requestedSeq > 0 ? $requestedSeq : $this->resolveNextDraftSequence($user->id, $draftId));

            $permanentCode = !empty($existingPayload['draft_code']) && $existingSeq > 0
                ? (string) $existingPayload['draft_code']
                : $this->buildDraftCode($finalSeq);

            $draft->payload = array_merge($existingPayload, $payload, [
                'draft_number' => $finalSeq,
                'draft_code' => $permanentCode,
            ]);
            $draft->save();
        });

        $allDrafts = $this->purgeExpiredDrafts($user->id);
        $savedPayload = $allDrafts[$draftId] ?? null;

        return response()->json([
            'ok' => true,
            'draft' => $savedPayload,
        ]);
    }

    public function deleteDraft(Request $r, string $draftKey): JsonResponse
    {
        if (!$this->draftsAvailable()) {
            return response()->json(['ok' => true]);
        }

        /** @var User $user */
        $user = $r->user();

        BookingDraft::where('user_id', $user->id)
            ->where('draft_key', $draftKey)
            ->delete();

        $this->deleteDraftFiles($user->id, $draftKey);

        return response()->json(['ok' => true]);
    }

    private function rescueValidFilesIntoDraft(Request $r, User $user, string $draftKey, ValidationException $e): void
    {
        if ($draftKey === '' || !$this->draftsAvailable()) {
            return;
        }

        $errors = $e->errors();
        if (!isset($errors['surat']) && !isset($errors['proposal'])) {
            return;
        }

        foreach (['surat', 'proposal'] as $kind) {
            if (isset($errors[$kind]) || !$r->hasFile($kind)) {
                continue;
            }

            $file = $r->file($kind);
            if (!$file || !$file->isValid()) {
                continue;
            }

            $isPdf = strtolower((string) $file->getClientOriginalExtension()) === 'pdf';
            if (!$isPdf || $file->getSize() > self::MAX_PDF_KB * 1024) {
                continue;
            }

            $this->storeFileInDraft($user, $draftKey, $kind, $file);
        }
    }

    public function store(Request $r)
    {
        /** @var User $user */
        $user = $r->user();

        if (!$this->profileIsComplete($user)) {
            return $this->redirectToIncompleteProfile($user);
        }

        $minimumDate = $this->getMinimumBookingDate();
        $minDateString = $minimumDate->toDateString();

        // File surat/proposal yang sudah tersimpan di draft boleh dipakai tanpa upload ulang.
        $submittedDraftKey = trim((string) $r->input('draft_id', ''));
        $submittedDraft = ($submittedDraftKey !== '' && $this->draftsAvailable())
            ? BookingDraft::where('user_id', $user->id)->where('draft_key', $submittedDraftKey)->first()
            : null;
        $draftSuratPath = $r->hasFile('surat') ? null : $this->existingDraftFilePath($submittedDraft, 'surat');
        $draftProposalPath = $r->hasFile('proposal') ? null : $this->existingDraftFilePath($submittedDraft, 'proposal');

        try {
            $data = $r->validate([
                'auditorium_id' => 'required|exists:auditoriums,id',
                'event_name' => 'required|string|max:255',
                'event_description' => 'nullable|string',
                'organization' => 'required|string|max:255',
                'surat_number' => 'required|string|max:100',
                'surat_date' => 'required|date',
                'booking_date' => ['required', 'date', 'after_or_equal:' . $minDateString],
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
                'surat' => ($draftSuratPath ? 'nullable' : 'required') . '|file|mimes:pdf|max:' . self::MAX_PDF_KB,
                'proposal' => ($draftProposalPath ? 'nullable' : 'required') . '|file|mimes:pdf|max:' . self::MAX_PDF_KB,
            ], array_merge($this->pdfValidationMessages(), [
                'booking_date.after_or_equal' => 'Tanggal kegiatan tidak memenuhi kriteria H-7. Pengajuan wajib dilakukan minimal 7 hari sebelum tanggal kegiatan.',
            ]));
        } catch (ValidationException $e) {
            // Jika salah satu file gagal (mis. ukuran > 5 MB), file lain yang valid
            // diselamatkan ke draft supaya tidak ikut hilang dan tidak perlu diunggah ulang.
            $this->rescueValidFilesIntoDraft($r, $user, $submittedDraftKey, $e);
            throw $e;
        }

        $requestedBookingDate = Carbon::parse($data['booking_date'], 'Asia/Jakarta')->startOfDay();
        if ($requestedBookingDate->lt($minimumDate)) {
            return back()->withInput()->withErrors([
                'booking_date' => 'Tanggal kegiatan tidak memenuhi kriteria H-7. Pengajuan wajib dilakukan minimal 7 hari sebelum tanggal kegiatan.',
            ]);
        }

        $sessionMatches = collect(config('booking_sessions.sessions', []))->contains(function (array $session) use ($data) {
            return ($session['start'] ?? '') === $data['start_time']
                && ($session['end'] ?? '') === $data['end_time'];
        });

        if (!$sessionMatches) {
            return back()->withInput()->withErrors([
                'start_time' => 'Sesi peminjaman tidak valid. Silakan pilih salah satu sesi yang tersedia.',
            ]);
        }

        $auditorium = Auditorium::findOrFail($data['auditorium_id']);
        if (!$auditorium->is_active) {
            $reason = trim((string) ($auditorium->deactivation_reason ?? ''));
            $reasonText = $reason !== '' ? " ({$reason})" : '';

            return back()->withInput()->withErrors([
                'auditorium_id' => "Auditorium {$auditorium->name} sedang dinonaktifkan dan tidak dapat dipinjam{$reasonText}.",
            ]);
        }

        $approvedConflict = Booking::where('auditorium_id', $data['auditorium_id'])
            ->whereDate('booking_date', $requestedBookingDate->toDateString())
            ->where('status', 'Disetujui')
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();

        if ($approvedConflict) {
            return back()->withInput()->withErrors([
                'start_time' => 'Jadwal bertabrakan dengan peminjaman yang sudah disetujui. Silakan pilih sesi lain.',
            ]);
        }

        $duplicatePending = Booking::where('user_id', $user->id)
            ->where('auditorium_id', $data['auditorium_id'])
            ->whereDate('booking_date', $requestedBookingDate->toDateString())
            ->where('status', 'Pending')
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();

        if ($duplicatePending) {
            return back()->withInput()->withErrors([
                'start_time' => 'Anda sudah memiliki pengajuan Pending pada auditorium, tanggal, dan sesi yang sama.',
            ]);
        }

        $suratPath = null;
        $proposalPath = null;

        try {
            $docDisk = \App\Support\Media::documentsDisk();

            if ($r->hasFile('surat')) {
                $suratPath = $r->file('surat')->store('surat-peminjaman', $docDisk);
            } elseif ($draftSuratPath) {
                $suratPath = 'surat-peminjaman/' . Str::random(40) . '.pdf';
                if (!Storage::disk($docDisk)->copy($draftSuratPath, $suratPath)) {
                    $suratPath = null;
                }
            }

            if ($r->hasFile('proposal')) {
                $proposalPath = $r->file('proposal')->store('proposal-kegiatan', $docDisk);
            } elseif ($draftProposalPath) {
                $proposalPath = 'proposal-kegiatan/' . Str::random(40) . '.pdf';
                if (!Storage::disk($docDisk)->copy($draftProposalPath, $proposalPath)) {
                    $proposalPath = null;
                }
            }

            if (!$suratPath || !$proposalPath) {
                throw new \RuntimeException('Upload berkas peminjaman gagal disimpan.');
            }
        } catch (\Throwable $e) {
            report($e);

            $uploaded = array_filter([$suratPath, $proposalPath]);
            if (!empty($uploaded)) {
                try {
                    Storage::disk(\App\Support\Media::documentsDisk())->delete($uploaded);
                } catch (\Throwable $cleanupError) {
                    report($cleanupError);
                }
            }

            return back()->withInput()->withErrors([
                'surat' => 'Berkas gagal diunggah ke penyimpanan. Silakan coba lagi beberapa saat atau hubungi admin.',
            ]);
        }

        unset($data['surat'], $data['proposal']);

        $data['booking_date'] = $requestedBookingDate->toDateString();
        $data['surat_path'] = $suratPath;
        $data['pic_name'] = $data['pic_name'] ?? '';
        $data['pic_phone'] = $data['pic_phone'] ?? '';
        $data['surat_number'] = trim($data['surat_number']);
        $data['proposal_path'] = $proposalPath;
        $data['user_id'] = $user->id;
        $data['applicant_role'] = $user->role;
        $data['applicant_identifier'] = $user->nim_nip;
        $data['applicant_faculty'] = $user->faculty;
        $data['applicant_program'] = $user->study_program;
        $data['applicant_unit'] = $user->employee_unit;
        $data['applicant_position'] = $user->position;
        $data['status'] = 'Pending';

        $hasSubCode = $this->hasSubmissionCodeColumn();

        try {
            DB::transaction(function () use ($data, $hasSubCode) {
                if ($hasSubCode) {
                    $nextSequence = ((int) Booking::lockForUpdate()->max('id')) + 1;
                    $data['submission_code'] = $this->buildSubmissionCode($nextSequence);
                }

                $booking = Booking::create($data);

                if ($hasSubCode && empty($booking->submission_code)) {
                    $booking->update([
                        'submission_code' => $this->buildSubmissionCode((int) $booking->id),
                    ]);
                }

                BookingHistory::create([
                    'booking_id' => $booking->id,
                    'admin_id' => null,
                    'from_status' => null,
                    'to_status' => 'Pending',
                    'note' => self::NOTE_PENDING,
                ]);
            });
        } catch (\Throwable $e) {
            try {
                Storage::disk(\App\Support\Media::documentsDisk())->delete([$suratPath, $proposalPath]);
            } catch (\Throwable $cleanupError) {
                report($cleanupError);
            }
            throw $e;
        }

        $submittedDraftId = trim((string) $r->input('draft_id', ''));
        if ($submittedDraftId !== '' && $this->draftsAvailable()) {
            BookingDraft::where('user_id', $user->id)
                ->where('draft_key', $submittedDraftId)
                ->delete();
            $this->deleteDraftFiles($user->id, $submittedDraftId);
        }

        return redirect()
            ->route($this->routePrefixForUser($user) . '.bookings')
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu verifikasi admin.');
    }

    public function cancel(Request $r, Booking $booking)
    {
        abort_unless((int) $booking->user_id === (int) $r->user()->id, 403);

        Booking::cancelExpiredPendingBookings();

        $cancelNote = self::NOTE_CANCELLED;
        $resultStatus = 'cancelled';
        $currentStatus = $booking->status;

        DB::transaction(function () use ($booking, $cancelNote, &$resultStatus, &$currentStatus) {
            $target = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $currentStatus = $target->status;

            if ($target->status !== 'Pending') {
                $resultStatus = 'not_pending';
                return;
            }

            $oldStatus = $target->status;

            $target->update([
                'status' => 'Dibatalkan',
                'admin_note' => $this->appendAdminNote($target->admin_note, $cancelNote),
            ]);

            BookingHistory::create([
                'booking_id' => $target->id,
                'admin_id' => null,
                'from_status' => $oldStatus,
                'to_status' => 'Dibatalkan',
                'note' => $cancelNote,
            ]);
        });

        if ($resultStatus === 'not_pending') {
            return back()->with('warning', 'Pengajuan ini sudah berstatus ' . $currentStatus . ' dan tidak dapat dibatalkan.');
        }

        return back()->with('success', 'Pengajuan berhasil dibatalkan.');
    }

    /**
     * Notifikasi / dashboard admin membawa ?booking_id=...&q=KODE. Jika status pengajuan sudah berubah
     * sejak tautan dibuat, arahkan ke halaman yang benar agar data + kode di kolom pencarian tetap tampil.
     */
    private function redirectToCorrectAdminPage(Request $request, bool $expectPending): ?RedirectResponse
    {
        if ($request->ajax() || ! $request->filled('booking_id') || ! $request->isMethod('get')) {
            return null;
        }

        $target = Booking::find((int) $request->booking_id);
        if (! $target) {
            return null;
        }

        $isPending = strtolower(trim((string) $target->status)) === 'pending';
        if ($isPending === $expectPending) {
            return null;
        }

        $code = $this->formatBookingCode($target);

        if ($isPending) {
            return redirect()->route('admin.bookings', [
                'q' => $code,
                'booking_id' => $target->id,
            ]);
        }

        return redirect()->route('admin.reports', array_filter([
            'q' => $code,
            'status' => in_array($target->status, ['Disetujui', 'Ditolak', 'Perlu Revisi', 'Dibatalkan'], true)
                ? $target->status
                : null,
            'booking_id' => $target->id,
        ]));
    }

    public function adminIndex(Request $request)
    {
        Booking::cancelExpiredPendingBookings();

        if ($redirect = $this->redirectToCorrectAdminPage($request, true)) {
            return $redirect;
        }

        $historyRelation = [
            'histories' => fn($q) => $q->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
        ];

        $query = Booking::with(array_merge(['user', 'auditorium'], $historyRelation))
            ->where('status', 'Pending')
            ->latest();

        if ($request->filled('booking_id')) {
            $query->where('id', (int) $request->booking_id);
        }

        if ($request->filled('q')) {
            $this->applyUniversalSearch($query, (string) $request->q);
        }

        if ($request->filled('auditorium')) {
            $query->where('auditorium_id', (int) $request->auditorium);
        }

        if ($request->filled('date')) {
            $query->whereDate('booking_date', $request->date);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('booking_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('booking_date', '<=', $request->end_date);
        }

        $perPage = in_array((int) $request->input('per_page'), [5, 10, 15, 25, 50, 100], true)
            ? (int) $request->input('per_page')
            : 10;

        $bookings = $query->paginate($perPage)->withQueryString();
        $pageItems = $bookings->getCollection();
        $extraDrawerBookings = collect();

        foreach ($pageItems as $item) {
            if ($item->status === 'Pending') {
                $conflicts = Booking::with(array_merge(['user', 'auditorium'], $historyRelation))
                    ->where('id', '!=', $item->id)
                    ->where('auditorium_id', $item->auditorium_id)
                    ->whereDate('booking_date', $item->booking_date)
                    ->whereIn('status', ['Pending', 'Disetujui'])
                    ->where('start_time', '<', $item->end_time)
                    ->where('end_time', '>', $item->start_time)
                    ->orderByRaw("CASE WHEN status = 'Disetujui' THEN 0 ELSE 1 END")
                    ->orderBy('created_at')
                    ->get();

                $item->setRelation('conflicts', $conflicts);

                foreach ($conflicts as $conflict) {
                    if (
                        !$pageItems->contains('id', $conflict->id) &&
                        !$extraDrawerBookings->contains('id', $conflict->id)
                    ) {
                        $subConflicts = Booking::with(array_merge(['user', 'auditorium'], $historyRelation))
                            ->where('id', '!=', $conflict->id)
                            ->where('auditorium_id', $conflict->auditorium_id)
                            ->whereDate('booking_date', $conflict->booking_date)
                            ->whereIn('status', ['Pending', 'Disetujui'])
                            ->where('start_time', '<', $conflict->end_time)
                            ->where('end_time', '>', $conflict->start_time)
                            ->orderByRaw("CASE WHEN status = 'Disetujui' THEN 0 ELSE 1 END")
                            ->orderBy('created_at')
                            ->get();

                        $conflict->setRelation('conflicts', $subConflicts);
                        $extraDrawerBookings->push($conflict);
                    }
                }
            } else {
                $item->setRelation('conflicts', collect());
            }
        }

        $stats = [
            'pending' => Booking::where('status', 'Pending')->count(),
            'approved' => Booking::where('status', 'Disetujui')->count(),
            'rejected' => Booking::where('status', 'Ditolak')->count(),
            'revision' => Booking::where('status', 'Perlu Revisi')->count(),
            'cancelled' => Booking::where('status', 'Dibatalkan')->count(),
            'total' => Booking::count(),
        ];

        $auditoriums = Auditorium::orderBy('name')->get();

        return view('admin.bookings', compact('bookings', 'stats', 'auditoriums', 'extraDrawerBookings'));
    }

    public function adminReports(Request $request)
    {
        Booking::cancelExpiredPendingBookings();

        if ($redirect = $this->redirectToCorrectAdminPage($request, false)) {
            return $redirect;
        }

        $query = $this->applyReportFilters(
            Booking::with([
                'user',
                'auditorium',
                'histories' => fn($q) => $q->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
            ]),
            $request
        );

        $sortBy = in_array($request->input('sort_by'), ['created_at', 'booking_date', 'event_name', 'status'], true)
            ? $request->input('sort_by')
            : 'created_at';
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDir);

        $perPage = in_array((int) $request->input('per_page'), [5, 10, 15, 25, 50, 100], true)
            ? (int) $request->input('per_page')
            : 10;

        $bookings = $query->paginate($perPage)->withQueryString();
        $extraDrawerBookings = collect();

        $stats = [
            'approved' => Booking::where('status', 'Disetujui')->count(),
            'rejected' => Booking::where('status', 'Ditolak')->count(),
            'revision' => Booking::where('status', 'Perlu Revisi')->count(),
            'cancelled' => Booking::where('status', 'Dibatalkan')->count(),
        ];

        $auditoriums = Auditorium::orderBy('name')->get();

        return view('admin.reports', compact('bookings', 'stats', 'auditoriums', 'extraDrawerBookings'));
    }

    public function adminReportsPdf(Request $request)
    {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);

        Booking::cancelExpiredPendingBookings();

        $query = $this->applyReportFilters(
            Booking::with([
                'user',
                'auditorium',
                'histories' => fn($q) => $q->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
            ]),
            $request
        );

        $sortBy = in_array($request->input('sort_by'), ['created_at', 'booking_date', 'event_name', 'status'], true)
            ? $request->input('sort_by')
            : 'created_at';
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDir);

        $bookings = $query->get();
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $periodeLabel = ($startDate || $endDate)
            ? (($startDate ? Carbon::parse($startDate)->format('d/m/Y') : 'Awal')
                . ' – '
                . ($endDate ? Carbon::parse($endDate)->format('d/m/Y') : 'Akhir'))
            : 'Semua Tanggal';
        $generatedAt = Carbon::now('Asia/Jakarta');

        $pdf = Pdf::loadView('admin.reports-pdf', compact('bookings', 'request', 'startDate', 'endDate', 'periodeLabel', 'generatedAt'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Laporan-Riwayat-Peminjaman-' . $generatedAt->format('Ymd-His') . '.pdf');
    }

    public function adminPendingExport(Request $request): StreamedResponse
    {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);

        $query = Booking::with(['user', 'auditorium'])
            ->where('status', 'Pending')
            ->latest();

        if ($request->filled('booking_id')) {
            $query->where('id', (int) $request->booking_id);
        }

        if ($request->filled('q')) {
            $this->applyUniversalSearch($query, (string) $request->q);
        }

        if ($request->filled('auditorium')) {
            $query->where('auditorium_id', (int) $request->auditorium);
        }

        if ($request->filled('date')) {
            $query->whereDate('booking_date', $request->date);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('booking_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('booking_date', '<=', $request->end_date);
        }

        return $this->streamBookingsCsv(
            $query->get(),
            'Pengajuan-Pending-Auditorium-' . Carbon::now('Asia/Jakarta')->format('Y-m-d_H-i') . '.csv'
        );
    }

    public function adminExport(Request $request): StreamedResponse
    {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);

        Booking::cancelExpiredPendingBookings();

        $query = $this->applyReportFilters(
            Booking::with(['user', 'auditorium']),
            $request
        );

        $sortBy = in_array($request->input('sort_by'), ['created_at', 'booking_date', 'event_name', 'status'], true)
            ? $request->input('sort_by')
            : 'created_at';
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDir);

        $bookings = $query->get();
        $filename = 'Data-Riwayat-Peminjaman-Auditorium-' . Carbon::now('Asia/Jakarta')->format('Y-m-d_H-i') . '.csv';

        return $this->streamBookingsCsv($bookings, $filename);
    }

    private function streamBookingsCsv(Collection $bookings, string $filename): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($bookings) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'No',
                'Kode Pengajuan',
                'Nama Peminjam',
                'NIM / NIP',
                'Fakultas / Unit Kerja',
                'Prodi / Jabatan',
                'Organisasi / Instansi',
                'Auditorium',
                'Nama Kegiatan',
                'Tanggal Kegiatan',
                'Sesi',
                'Status',
                'Tanggal Pengajuan',
            ], ';');

            foreach ($bookings as $index => $item) {
                $fakultasUnit = $item->applicant_faculty ?: ($item->applicant_unit ?: '-');
                $prodiJabatan = $item->applicant_program ?: ($item->applicant_position ?: '-');
                $bookingDate = $item->booking_date
                    ? Carbon::parse($item->booking_date)->format('d/m/Y')
                    : '-';
                $createdAt = $item->created_at
                    ? Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i')
                    : '-';
                $bookingCode = $this->formatBookingCode($item);

                fputcsv($file, [
                    $index + 1,
                    $bookingCode,
                    $item->user->name ?? '-',
                    $item->applicant_identifier ?: ($item->user->nim_nip ?? $item->user->nim ?? $item->user->nip ?? '-'),
                    $fakultasUnit,
                    $prodiJabatan,
                    $item->organization ?? '-',
                    $item->auditorium->name ?? '-',
                    $item->event_name ?? '-',
                    $bookingDate,
                    $item->session_display,
                    $item->status ?? '-',
                    $createdAt,
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function previewBorrowerLetter(Booking $booking)
    {
        abort_unless(Auth::check(), 403);
        abort_unless(in_array(Auth::user()->role, ['mahasiswa', 'pegawai', 'dosen', 'tendik', 'dosen & tendik'], true), 403);
        abort_unless((int) $booking->user_id === (int) Auth::id(), 403);
        abort_unless($booking->surat_path && Storage::disk(\App\Support\Media::documentsDisk())->exists($booking->surat_path), 404, 'File surat peminjaman tidak ditemukan.');

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(\App\Support\Media::documentsDisk());

        return $disk->response(
            $booking->surat_path,
            'Surat-Peminjaman-' . $this->formatBookingCode($booking) . '.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
            ],
            'inline'
        );
    }

    public function previewBorrowerProposal(Booking $booking)
    {
        abort_unless(Auth::check(), 403);
        abort_unless(in_array(Auth::user()->role, ['mahasiswa', 'pegawai', 'dosen', 'tendik', 'dosen & tendik'], true), 403);
        abort_unless((int) $booking->user_id === (int) Auth::id(), 403);
        abort_unless($booking->proposal_path && Storage::disk(\App\Support\Media::documentsDisk())->exists($booking->proposal_path), 404, 'File proposal kegiatan tidak ditemukan.');

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(\App\Support\Media::documentsDisk());

        return $disk->response(
            $booking->proposal_path,
            'Proposal-Kegiatan-' . $this->formatBookingCode($booking) . '.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
            ],
            'inline'
        );
    }

    public function downloadLetter(Booking $booking)
    {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);

        abort_unless(
            $booking->surat_path && Storage::disk(\App\Support\Media::documentsDisk())->exists($booking->surat_path),
            404,
            'File surat peminjaman tidak ditemukan.'
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(\App\Support\Media::documentsDisk());

        return $disk->response(
            $booking->surat_path,
            'Surat-Peminjaman-' . $this->formatBookingCode($booking) . '.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
            ],
            'inline'
        );
    }

    public function downloadProposal(Booking $booking)
    {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);

        abort_unless(
            $booking->proposal_path && Storage::disk(\App\Support\Media::documentsDisk())->exists($booking->proposal_path),
            404,
            'File proposal kegiatan tidak ditemukan.'
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(\App\Support\Media::documentsDisk());

        return $disk->response(
            $booking->proposal_path,
            'Proposal-Kegiatan-' . $this->formatBookingCode($booking) . '.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
            ],
            'inline'
        );
    }

    public function decide(Request $r, Booking $booking)
    {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);

        $data = $r->validate([
            'status' => 'required|in:Disetujui,Ditolak,Perlu Revisi',
            'admin_note' => 'nullable|string|max:2000',
            'conflict_rejection_reason' => 'nullable|string|max:2000',
        ]);

        if ($data['status'] === 'Perlu Revisi' && blank($data['admin_note'] ?? null)) {
            throw ValidationException::withMessages([
                'admin_note' => 'Catatan revisi wajib diisi agar peminjam mengetahui bagian yang harus diperbaiki.',
            ]);
        }

        if ($booking->status !== 'Pending') {
            return back()->with('warning', 'Pengajuan ini sudah diproses sebelumnya dengan status: ' . $booking->status . '.');
        }

        $alreadyProcessedStatus = null;

        DB::transaction(function () use ($r, $booking, $data, &$alreadyProcessedStatus) {
            $target = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($target->status !== 'Pending') {
                $alreadyProcessedStatus = $target->status;
                return;
            }

            $overlapQuery = Booking::where('id', '!=', $target->id)
                ->where('auditorium_id', $target->auditorium_id)
                ->whereDate('booking_date', $target->booking_date)
                ->where('start_time', '<', $target->end_time)
                ->where('end_time', '>', $target->start_time);

            if ($data['status'] === 'Disetujui') {
                $approvedConflict = (clone $overlapQuery)
                    ->where('status', 'Disetujui')
                    ->lockForUpdate()
                    ->exists();

                if ($approvedConflict) {
                    throw ValidationException::withMessages([
                        'conflict' => 'Jadwal tidak dapat disetujui karena slot auditorium sudah dikunci oleh peminjaman lain.',
                    ]);
                }

                $pendingConflicts = (clone $overlapQuery)
                    ->where('status', 'Pending')
                    ->lockForUpdate()
                    ->get();

                if ($pendingConflicts->isNotEmpty() && blank($data['conflict_rejection_reason'] ?? null)) {
                    throw ValidationException::withMessages([
                        'conflict_rejection_reason' => 'Alasan penolakan otomatis wajib diisi karena terdapat pengajuan lain yang bentrok.',
                    ]);
                }

                foreach ($pendingConflicts as $conflict) {
                    $oldStatus = $conflict->status;
                    $autoNote = $this->formatDecisionBracketNote(
                        'Ditolak',
                        $data['conflict_rejection_reason'] ?? null,
                        true
                    );

                    $conflict->update([
                        'status' => 'Ditolak',
                        'admin_note' => $this->appendAdminNote($conflict->admin_note, $autoNote),
                    ]);

                    BookingHistory::create([
                        'booking_id' => $conflict->id,
                        'admin_id' => $r->user()->id,
                        'from_status' => $oldStatus,
                        'to_status' => 'Ditolak',
                        'note' => $autoNote,
                    ]);
                }
            }

            $oldStatus = $target->status;
            $formattedNote = $this->formatDecisionBracketNote($data['status'], $data['admin_note'] ?? null);

            $target->update([
                'status' => $data['status'],
                'admin_note' => $this->appendAdminNote($target->admin_note, $formattedNote),
            ]);

            BookingHistory::create([
                'booking_id' => $target->id,
                'admin_id' => $r->user()->id,
                'from_status' => $oldStatus,
                'to_status' => $data['status'],
                'note' => $formattedNote,
            ]);
        });

        if ($alreadyProcessedStatus !== null) {
            return back()->with('warning', 'Pengajuan ini sudah diproses sebelumnya dengan status: ' . $alreadyProcessedStatus . '.');
        }

        return back()->with('success', 'Keputusan pengajuan berhasil disimpan.');
    }

    public function downloadTemplateSurat(Request $request): RedirectResponse
    {
        return redirect()->away(self::TEMPLATE_SURAT_URL);
    }
}

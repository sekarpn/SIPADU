<?php

namespace App\Http\Controllers;

use App\Models\Auditorium;
use App\Models\Booking;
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
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    private const DRAFT_TTL_DAYS = 7;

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

    private function isDraftExpired(mixed $draft, Carbon $cutoff): bool
    {
        if (!is_array($draft)) {
            return true;
        }

        if (!empty($draft['updated_at'])) {
            try {
                return Carbon::parse((string) $draft['updated_at'], 'Asia/Jakarta')->lt($cutoff);
            } catch (\Throwable) {
                return true;
            }
        }

        $id = (string) ($draft['id'] ?? '');
        if (preg_match('/^draft_(\d+)$/', $id, $matches)) {
            $rawTs = (int) $matches[1];
            $epochSec = $rawTs > 9999999999 ? (int) floor($rawTs / 1000) : $rawTs;

            return Carbon::createFromTimestamp($epochSec, 'Asia/Jakarta')->lt($cutoff);
        }

        return true;
    }

    private function purgeExpiredDrafts(int $userId): array
    {
        $sessionKey = "booking_drafts.{$userId}";
        $drafts = session()->get($sessionKey, []);

        if (!is_array($drafts) || empty($drafts)) {
            return [];
        }

        $cutoff = Carbon::now('Asia/Jakarta')->subDays(self::DRAFT_TTL_DAYS);
        $validDrafts = [];
        $hasExpired = false;
        $draftNumber = 1;
        $hasRenumbered = false;

        foreach ($drafts as $key => $draft) {
            if ($this->isDraftExpired($draft, $cutoff)) {
                $hasExpired = true;
                continue;
            }

            if (is_array($draft)) {
                $expectedCode = 'DRAFT-' . str_pad((string) $draftNumber, 4, '0', STR_PAD_LEFT);
                if (($draft['draft_code'] ?? '') !== $expectedCode) {
                    $hasRenumbered = true;
                }
                $draft['draft_code'] = $expectedCode;
                $draftNumber++;
            }

            $validDrafts[$key] = $draft;
        }

        if ($hasExpired || $hasRenumbered) {
            session()->put($sessionKey, $validDrafts);
        }

        return $validDrafts;
    }

    private function formatBookingCode(Booking $booking): string
    {
        if (!empty($booking->submission_code)) {
            return (string) $booking->submission_code;
        }

        return $this->buildSubmissionCode((int) $booking->id);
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

        return $query->where(function (Builder $q) use ($term, $numericId, $hasSubCode) {
            if ($numericId !== null) {
                $q->orWhere('id', $numericId);
            }

            if ($hasSubCode) {
                $q->orWhere('submission_code', 'like', "%{$term}%");
            }

            $q->orWhereRaw("CONCAT('SPD-', LPAD(id, 4, '0')) LIKE ?", ["%{$term}%"])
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
                ->orWhereDate('booking_date', 'like', "%{$term}%")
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
        $serverDrafts = $this->purgeExpiredDrafts($user->id);

        $perPage = in_array((int) $r->input('per_page'), [5, 10, 15, 25, 50, 100], true)
            ? (int) $r->input('per_page')
            : 10;

        $query = Booking::with(['auditorium', 'histories'])
            ->where('user_id', $user->id)
            ->latest();

        if ($r->filled('q')) {
            $this->applyUniversalSearch($query, (string) $r->q);
        }

        $bookings = $query->paginate($perPage)->withQueryString();
        $view = $user->role === 'pegawai' ? 'pegawai.bookings' : 'borrower.bookings';

        return view($view, compact('bookings', 'serverDrafts'));
    }

    private function profileIsComplete(User $user): bool
    {
        return $user->hasCompleteProfile();
    }

    private function redirectToIncompleteProfile(User $user): RedirectResponse
    {
        $route = $user->role === 'pegawai' ? 'pegawai.profile' : 'borrower.profile';

        return redirect()
            ->route($route)
            ->with('profile_incomplete', 'Lengkapi data profil terlebih dahulu sebelum mengajukan peminjaman.');
    }

    public function create(Request $r)
    {
        /** @var User $user */
        $user = $r->user();
        $profileComplete = $this->profileIsComplete($user);
        $auditoriums = Auditorium::where('is_active', true)->orderBy('name')->get();
        $selected = $r->query('auditorium') ?? $r->query('auditorium_id');

        if ($selected) {
            $requestedAuditorium = Auditorium::find($selected);
            if ($requestedAuditorium && !$requestedAuditorium->is_active) {
                $reason = trim((string) ($requestedAuditorium->deactivation_reason ?? ''));
                $reasonText = $reason !== '' ? " Keterangan: {$reason}" : '';
                $dashboardRoute = $user->role === 'pegawai' ? 'pegawai.dashboard' : 'borrower.dashboard';

                return redirect()
                    ->route($dashboardRoute)
                    ->with('error', "Auditorium {$requestedAuditorium->name} sedang dinonaktifkan dan tidak dapat diajukan.{$reasonText}");
            }
        }

        $minBookingCarbon = $this->getMinimumBookingDate();
        $minBookingDate = $minBookingCarbon->toDateString();
        $minBookingDateFormatted = $minBookingCarbon->translatedFormat('d F Y');

        $serverDrafts = $this->purgeExpiredDrafts($user->id);
        $draftId = trim((string) $r->query('draft_id', ''));
        $activeDraft = ($draftId !== '' && isset($serverDrafts[$draftId])) ? $serverDrafts[$draftId] : null;

        if ($activeDraft === null && $draftId !== '') {
            $draftId = '';
        }

        if (is_array($activeDraft) && !empty($activeDraft['booking_date']) && $activeDraft['booking_date'] < $minBookingDate) {
            $activeDraft['booking_date'] = '';
        }

        $view = $user->role === 'pegawai' ? 'pegawai.booking-form' : 'borrower.booking-form';
        $studentOrganizations = config('organization.student_organizations', []);

        return view($view, compact(
            'auditoriums',
            'selected',
            'profileComplete',
            'studentOrganizations',
            'activeDraft',
            'draftId',
            'minBookingDate',
            'minBookingDateFormatted'
        ));
    }

    public function saveDraft(Request $r): JsonResponse
    {
        /** @var User $user */
        $user = $r->user();

        $drafts = $this->purgeExpiredDrafts($user->id);

        $draftId = trim((string) $r->input('id', ''));
        if ($draftId === '') {
            $draftId = 'draft_' . Carbon::now('Asia/Jakarta')->valueOf();
        }

        $draftNumber = 1;
        foreach ($drafts as $savedId => $savedDraft) {
            if (!is_array($savedDraft)) {
                continue;
            }
            $drafts[$savedId]['draft_code'] = 'DRAFT-' . str_pad((string) $draftNumber, 4, '0', STR_PAD_LEFT);
            $draftNumber++;
        }

        $existingDraft = $drafts[$draftId] ?? null;
        $draftCode = is_array($existingDraft)
            ? (string) ($existingDraft['draft_code'] ?? 'DRAFT-' . str_pad((string) $draftNumber, 4, '0', STR_PAD_LEFT))
            : 'DRAFT-' . str_pad((string) $draftNumber, 4, '0', STR_PAD_LEFT);

        $minBookingDate = $this->getMinimumBookingDate()->toDateString();

        $allowedFields = [
            'auditorium_id',
            'event_name',
            'event_description',
            'organization',
            'surat_number',
            'surat_date',
            'booking_date',
            'start_time',
            'end_time',
        ];

        $nowJakarta = Carbon::now('Asia/Jakarta');

        $payload = [
            'id' => $draftId,
            'draft_code' => $draftCode,
            'updated_at' => $nowJakarta->toIso8601String(),
        ];

        $hasValue = false;
        foreach ($allowedFields as $field) {
            $val = trim((string) $r->input($field, ''));

            if ($field === 'booking_date' && $val !== '' && $val < $minBookingDate) {
                $val = '';
            }

            $payload[$field] = $val;
            if ($val !== '') {
                $hasValue = true;
            }
        }

        if ($hasValue) {
            $sessionKey = "booking_drafts.{$user->id}";
            $drafts[$draftId] = $payload;
            session()->put($sessionKey, $drafts);
        }

        return response()->json([
            'ok' => true,
            'draft' => $payload,
        ]);
    }

    public function deleteDraft(Request $r, string $draftKey): JsonResponse
    {
        /** @var User $user */
        $user = $r->user();

        $this->purgeExpiredDrafts($user->id);
        $sessionKey = "booking_drafts.{$user->id}";
        $drafts = session()->get($sessionKey, []);
        if (is_array($drafts) && array_key_exists($draftKey, $drafts)) {
            unset($drafts[$draftKey]);
            session()->put($sessionKey, $drafts);
        }

        return response()->json(['ok' => true]);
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
            'surat' => 'required|file|mimes:pdf|max:5120',
            'proposal' => 'required|file|mimes:pdf|max:5120',
        ], [
            'booking_date.after_or_equal' => "Tanggal kegiatan tidak memenuhi kriteria H-7. Pengajuan maksimal dilakukan 7 hari sebelum kegiatan",
        ]);

        $requestedBookingDate = Carbon::parse($data['booking_date'], 'Asia/Jakarta')->startOfDay();
        if ($requestedBookingDate->lt($minimumDate)) {
            return back()->withInput()->withErrors([
                'booking_date' => "Tanggal kegiatan tidak memenuhi kriteria H-7. Pengajuan maksimal dilakukan 7 hari sebelum kegiatan.",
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

        $conflict = Booking::where('auditorium_id', $data['auditorium_id'])
            ->whereDate('booking_date', $data['booking_date'])
            ->where('status', 'Disetujui')
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();

        if ($conflict) {
            return back()->withInput()->withErrors([
                'start_time' => 'Jadwal bertabrakan dengan peminjaman yang sudah disetujui. Silakan pilih sesi lain.',
            ]);
        }

        $suratPath = $r->file('surat')->store('surat-peminjaman', 'local');
        $proposalPath = $r->file('proposal')->store('proposal-kegiatan', 'local');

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
                    'note' => 'Pengajuan peminjaman dikirim oleh peminjam dan menunggu verifikasi admin.',
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete([$suratPath, $proposalPath]);
            throw $e;
        }

        $submittedDraftId = trim((string) $r->input('draft_id', ''));
        if ($submittedDraftId !== '') {
            $sessionKey = "booking_drafts.{$user->id}";
            $drafts = session()->get($sessionKey, []);
            if (is_array($drafts)) {
                unset($drafts[$submittedDraftId]);
                session()->put($sessionKey, $drafts);
            }
        }

        return redirect()
            ->route($user->role === 'pegawai' ? 'pegawai.bookings' : 'borrower.bookings')
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu verifikasi admin.');
    }

    public function cancel(Request $r, Booking $booking)
    {
        abort_unless($booking->user_id === $r->user()->id, 403);

        Booking::cancelExpiredPendingBookings();

        $cancelNote = '[Pengajuan dibatalkan oleh peminjam.]';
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
                'admin_note' => filled($target->admin_note)
                    ? trim($target->admin_note) . "\n\n" . $cancelNote
                    : $cancelNote,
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

    public function adminIndex(Request $request)
    {
        Booking::cancelExpiredPendingBookings();

        $query = Booking::with(['user', 'auditorium', 'histories'])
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
                $conflicts = Booking::with(['user', 'auditorium', 'histories'])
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
                        $subConflicts = Booking::with(['user', 'auditorium', 'histories'])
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

        $query = $this->applyReportFilters(
            Booking::with(['user', 'auditorium', 'histories']),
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
            Booking::with(['user', 'auditorium', 'histories']),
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
        abort_unless(in_array(Auth::user()->role, ['mahasiswa', 'pegawai'], true), 403);
        abort_unless((int) $booking->user_id === (int) Auth::id(), 403);
        abort_unless($booking->surat_path && Storage::disk('local')->exists($booking->surat_path), 404, 'File surat peminjaman tidak ditemukan.');

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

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

    public function downloadLetter(Booking $booking)
    {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);

        abort_unless(
            $booking->surat_path && Storage::disk('local')->exists($booking->surat_path),
            404,
            'File surat peminjaman tidak ditemukan.'
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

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
            $booking->proposal_path && Storage::disk('local')->exists($booking->proposal_path),
            404,
            'File proposal kegiatan tidak ditemukan.'
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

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
                    $autoNote = '[Ditolak otomatis karena bentrok: ' . trim((string) $data['conflict_rejection_reason']) . ']';
                    $combinedNote = filled($conflict->admin_note)
                        ? trim($conflict->admin_note) . "\n\n" . $autoNote
                        : $autoNote;

                    $conflict->update([
                        'status' => 'Ditolak',
                        'admin_note' => $combinedNote,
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
            $newNote = $data['admin_note'] ?? null;

            if (filled($newNote) && filled($target->admin_note) && trim($target->admin_note) !== trim($newNote)) {
                $finalNote = trim($target->admin_note) . "\n\n" . trim($newNote);
            } else {
                $finalNote = filled($newNote) ? trim($newNote) : $target->admin_note;
            }

            $target->update([
                'status' => $data['status'],
                'admin_note' => $finalNote,
            ]);

            BookingHistory::create([
                'booking_id' => $target->id,
                'admin_id' => $r->user()->id,
                'from_status' => $oldStatus,
                'to_status' => $data['status'],
                'note' => filled($newNote) ? trim($newNote) : null,
            ]);
        });

        if ($alreadyProcessedStatus !== null) {
            return back()->with('warning', 'Pengajuan ini sudah diproses sebelumnya dengan status: ' . $alreadyProcessedStatus . '.');
        }

        return back()->with('success', 'Keputusan pengajuan berhasil disimpan.');
    }

    public function downloadTemplateSurat(Request $request)
    {
        $user = $request->user();

        $data = [
            'tanggal_surat' => Carbon::now('Asia/Jakarta')->translatedFormat('d F Y'),
            'nama_peminjam' => $user->name ?? '........................................',
            'nomor_induk' => $user->nim ?? $user->nip ?? $user->nim_nip ?? '........................................',
            'no_telepon' => $user->phone ?? $user->no_telepon ?? '........................................',
        ];

        $pdf = Pdf::loadView('pdf.template-surat-peminjaman', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->download('Template_Surat_Permohonan_Auditorium_UPNVJ.pdf');
    }
}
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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    private function applyUniversalSearch(Builder $query, string $rawTerm): Builder
    {
        $term = trim($rawTerm);
        if ($term === '') {
            return $query;
        }

        $numericId = null;
        if (preg_match('/^(?:#?spd[-\s]*)?0*(\d+)$/i', $term, $matches)) {
            $numericId = (int) $matches[1];
        }

        return $query->where(function (Builder $q) use ($term, $numericId) {
            if ($numericId !== null) {
                $q->orWhere('id', $numericId);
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
            $query->where('id', $request->booking_id);
        }

        if ($request->filled('q')) {
            $this->applyUniversalSearch($query, (string) $request->q);
        }

        if ($request->filled('status') && $request->status !== 'Pending') {
            $query->where('status', $request->status);
        }

        if ($request->filled('auditorium')) {
            $query->where('auditorium_id', $request->auditorium);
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
        Booking::cancelExpiredPendingBookings();

        $perPage = in_array((int) $r->input('per_page'), [5, 10, 15, 25, 50, 100], true)
            ? (int) $r->input('per_page')
            : 10;

        $query = Booking::with(['auditorium', 'histories'])
            ->where('user_id', $r->user()->id)
            ->latest();

        if ($r->filled('q')) {
            $this->applyUniversalSearch($query, (string) $r->q);
        }

        $bookings = $query->paginate($perPage)->withQueryString();
        $serverDrafts = session()->get("booking_drafts.{$r->user()->id}", []);
        $view = $r->user()->role === 'pegawai' ? 'pegawai.bookings' : 'borrower.bookings';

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

        $draftId = (string) $r->query('draft_id', '');
        $serverDrafts = session()->get("booking_drafts.{$user->id}", []);
        $activeDraft = $draftId !== '' ? ($serverDrafts[$draftId] ?? null) : null;

        $view = $user->role === 'pegawai' ? 'pegawai.booking-form' : 'borrower.booking-form';
        $studentOrganizations = config('organization.student_organizations', []);

        return view($view, compact('auditoriums', 'selected', 'profileComplete', 'studentOrganizations', 'activeDraft', 'draftId'));
    }

    public function saveDraft(Request $r): JsonResponse
    {
        /** @var User $user */
        $user = $r->user();

        $draftId = trim((string) $r->input('id', ''));
        if ($draftId === '') {
            $draftId = 'draft_' . now()->timestamp;
        }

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

        $payload = [
            'id' => $draftId,
            'draft_code' => 'DRAFT-' . strtoupper(substr($draftId, -4)),
            'updated_at' => now()->toIso8601String(),
        ];

        $hasValue = false;
        foreach ($allowedFields as $field) {
            $val = trim((string) $r->input($field, ''));
            $payload[$field] = $val;
            if ($val !== '') {
                $hasValue = true;
            }
        }

        if ($hasValue) {
            $sessionKey = "booking_drafts.{$user->id}";
            $drafts = session()->get($sessionKey, []);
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

        $sessionKey = "booking_drafts.{$user->id}";
        $drafts = session()->get($sessionKey, []);
        unset($drafts[$draftKey]);
        session()->put($sessionKey, $drafts);

        return response()->json(['ok' => true]);
    }

    public function store(Request $r)
    {
        /** @var User $user */
        $user = $r->user();

        if (!$this->profileIsComplete($user)) {
            return $this->redirectToIncompleteProfile($user);
        }

        $data = $r->validate([
            'auditorium_id' => 'required|exists:auditoriums,id',
            'event_name' => 'required|string|max:255',
            'event_description' => 'nullable|string',
            'organization' => 'required|string|max:255',
            'surat_number' => 'required|string|max:100',
            'surat_date' => 'required|date',
            'booking_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'surat' => 'required|file|mimes:pdf|max:5120',
            'proposal' => 'required|file|mimes:pdf|max:5120',
        ]);

        // Tolak tanggal acara yang kurang dari 7 hari kalender penuh dari tanggal pengajuan (WIB).
        $requestedBookingDate = Carbon::parse($data['booking_date'], 'Asia/Jakarta')->startOfDay();
        $minimumDate = Carbon::now('Asia/Jakarta')->startOfDay()->addDays(7);
        if ($requestedBookingDate->lt($minimumDate)) {
            return back()->withInput()->withErrors([
                'booking_date' => 'Tanggal acara wajib minimal 7 hari dari tanggal pengajuan (H-7). Silakan pilih tanggal ' . $minimumDate->toDateString() . ' atau setelahnya.',
            ]);
        }

        // Validasi waktu harus cocok dengan salah satu sesi pada konfigurasi pusat.
        $sessionMatches = collect(config('booking_sessions.sessions'))->contains(function (array $session) use ($data) {
            return $session['start'] === $data['start_time'] && $session['end'] === $data['end_time'];
        });

        if (!$sessionMatches) {
            return back()->withInput()->withErrors([
                'start_time' => 'Sesi peminjaman tidak valid. Silakan pilih salah satu sesi yang tersedia.',
            ]);
        }

        // Pastikan auditorium masih aktif saat pengajuan dikirim
        $auditorium = Auditorium::findOrFail($data['auditorium_id']);
        if (!$auditorium->is_active) {
            $reason = trim((string) ($auditorium->deactivation_reason ?? ''));
            $reasonText = $reason !== '' ? " ({$reason})" : '';

            return back()->withInput()->withErrors([
                'auditorium_id' => "Auditorium {$auditorium->name} sedang dinonaktifkan dan tidak dapat dipinjam{$reasonText}.",
            ]);
        }

        // Cek jadwal bentrok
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

        // Simpan surat peminjaman & proposal kegiatan PDF
        $suratPath = $r->file('surat')->store('surat-peminjaman', 'local');
        $proposalPath = $r->file('proposal')->store('proposal-kegiatan', 'local');

        unset($data['surat'], $data['proposal']);

        $data['surat_path'] = $suratPath;
        $data['pic_name'] = '';
        $data['pic_phone'] = '';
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

        DB::transaction(function () use ($data) {
            $booking = Booking::create($data);

            BookingHistory::create([
                'booking_id' => $booking->id,
                'admin_id' => null,
                'from_status' => null,
                'to_status' => 'Pending',
                'note' => 'Pengajuan peminjaman dikirim oleh peminjam dan menunggu verifikasi admin.',
            ]);
        });

        // Bersihkan draft server jika pengajuan berasal dari draft
        $submittedDraftId = trim((string) $r->input('draft_id', ''));
        if ($submittedDraftId !== '') {
            $sessionKey = "booking_drafts.{$user->id}";
            $drafts = session()->get($sessionKey, []);
            unset($drafts[$submittedDraftId]);
            session()->put($sessionKey, $drafts);
        }

        return redirect()
            ->route($user->role === 'pegawai' ? 'pegawai.bookings' : 'borrower.bookings')
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu verifikasi admin.');
    }

    public function cancel(Request $r, Booking $booking)
    {
        abort_unless($booking->user_id === $r->user()->id, 403);

        Booking::cancelExpiredPendingBookings();
        $booking->refresh();

        if ($booking->status !== 'Pending') {
            return back()->with('warning', 'Pengajuan ini sudah berstatus ' . $booking->status . ' dan tidak dapat dibatalkan.');
        }

        $cancelNote = 'Pengajuan dibatalkan oleh pemohon.';

        DB::transaction(function () use ($booking, $cancelNote) {
            $oldStatus = $booking->status;

            $booking->update([
                'status' => 'Dibatalkan',
                'admin_note' => filled($booking->admin_note)
                    ? trim($booking->admin_note) . "\n\n" . $cancelNote
                    : $cancelNote,
            ]);

            BookingHistory::create([
                'booking_id' => $booking->id,
                'admin_id' => null,
                'from_status' => $oldStatus,
                'to_status' => 'Dibatalkan',
                'note' => $cancelNote,
            ]);
        });

        return back()->with('success', 'Pengajuan berhasil dibatalkan.');
    }

    public function adminIndex(Request $request)
    {
        Booking::cancelExpiredPendingBookings();

        $query = Booking::with(['user', 'auditorium', 'histories'])
            ->where('status', 'Pending')
            ->latest();

        if ($request->filled('booking_id')) {
            $query->where('id', $request->booking_id);
        }

        if ($request->filled('q')) {
            $this->applyUniversalSearch($query, (string) $request->q);
        }

        if ($request->filled('auditorium')) {
            $query->where('auditorium_id', $request->auditorium);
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
        $generatedAt = now()->timezone('Asia/Jakarta');

        $pdf = Pdf::loadView('admin.reports-pdf', compact('bookings', 'request', 'startDate', 'endDate', 'periodeLabel', 'generatedAt'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Laporan-Riwayat-Peminjaman-' . now()->format('Ymd-His') . '.pdf');
    }

    public function adminPendingExport(Request $request): StreamedResponse
    {
        $query = Booking::with(['user', 'auditorium'])
            ->where('status', 'Pending')
            ->latest();

        if ($request->filled('booking_id')) {
            $query->where('id', $request->booking_id);
        }

        if ($request->filled('q')) {
            $this->applyUniversalSearch($query, (string) $request->q);
        }

        if ($request->filled('auditorium')) {
            $query->where('auditorium_id', $request->auditorium);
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
            'Pengajuan-Pending-Auditorium-' . now()->format('Y-m-d_H-i') . '.csv'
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
        $filename = 'Data-Riwayat-Peminjaman-Auditorium-' . now()->format('Y-m-d_H-i') . '.csv';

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
                    ? $item->created_at->format('d/m/Y H:i')
                    : '-';
                $bookingCode = 'SPD-' . str_pad((string) $item->id, 4, '0', STR_PAD_LEFT);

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

    public function downloadLetter(Booking $booking)
    {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);

        abort_unless(
            $booking->surat_path && Storage::disk('local')->exists($booking->surat_path),
            404,
            'File surat peminjaman tidak ditemukan.'
        );

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->response(
            $booking->surat_path,
            'Surat-Peminjaman-' . $booking->id . '.pdf',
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

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->response(
            $booking->proposal_path,
            'Proposal-Kegiatan-' . $booking->id . '.pdf',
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
                    $autoNote = '[Ditolak otomatis karena bentrok] ' . $data['conflict_rejection_reason'];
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
                'note' => $newNote,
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
            'tanggal_surat' => now()->translatedFormat('d F Y'),
            'nama_pemohon' => $user->name ?? '........................................',
            'nomor_induk' => $user->nim ?? $user->nip ?? $user->nomor_identitas ?? '........................................',
            'no_telepon' => $user->phone ?? $user->no_telepon ?? '........................................',
        ];

        $pdf = Pdf::loadView('pdf.template-surat-peminjaman', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->download('Template_Surat_Permohonan_Auditorium_UPNVJ.pdf');
    }
}
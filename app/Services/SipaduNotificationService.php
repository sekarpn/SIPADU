<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\SipaduActivityNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

class SipaduNotificationService
{
    private static function formatSubmissionCode(Booking $booking): string
    {
        return !empty($booking->submission_code)
            ? (string) $booking->submission_code
            : 'SPD-' . str_pad((int) $booking->id, 4, '0', STR_PAD_LEFT);
    }

    private static function formatBookingDate(Booking $booking): string
    {
        $rawDate = $booking->booking_date ?? $booking->event_date ?? $booking->date ?? null;
        if (empty($rawDate)) {
            return 'Tanggal belum ditentukan';
        }

        try {
            return Carbon::parse($rawDate)->locale('id')->translatedFormat('d M Y');
        } catch (\Throwable) {
            return (string) $rawDate;
        }
    }

    private static function buildBookingMetadata(Booking $booking): array
    {
        $booking->loadMissing(['auditorium', 'user']);

        return [
            'booking_id' => (int) $booking->id,
            'submission_code' => self::formatSubmissionCode($booking),
            'event_name' => (string) ($booking->event_name ?? 'Kegiatan'),
            'auditorium_name' => (string) ($booking->auditorium->name ?? 'Auditorium'),
            'booking_date' => self::formatBookingDate($booking),
        ];
    }

    /* Notifikasi saat Admin memperbarui konten informasi (Alur, SOP, FAQ, Kontak) */
    public static function notifyContentUpdated(string $sectionTitle, ?int $actorId = null): void
    {
        $recipients = User::query()
            ->where('system_notifications', true)
            ->when($actorId, fn($q) => $q->where('id', '!=', $actorId))
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new SipaduActivityNotification(
            type: 'content_updated',
            title: 'Pembaruan Informasi: ' . $sectionTitle,
            message: 'Admin telah memperbarui informasi ' . $sectionTitle . '. Silakan periksa ketentuan terbaru sebelum mengajukan peminjaman.',
            url: url('/')
        ));
    }

    /* Notifikasi saat Admin menambah atau memperbarui data auditorium */
    public static function notifyAuditoriumUpdated(string $auditoriumName, string $action = 'diperbarui', ?int $actorId = null): void
    {
        $recipients = User::query()
            ->where('system_notifications', true)
            ->when($actorId, fn($q) => $q->where('id', '!=', $actorId))
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new SipaduActivityNotification(
            type: 'auditorium_updated',
            title: 'Data Auditorium ' . ucfirst($action),
            message: 'Informasi fasilitas atau jadwal operasional ' . $auditoriumName . ' telah ' . $action . ' oleh Admin.',
            url: url('/dashboard')
        ));
    }

    /* Notifikasi keputusan peminjaman ke peminjam */
    public static function notifyBookingDecision(
        User $applicant,
        Booking|string $bookingOrEventName,
        string $status,
        ?string $note = null,
        ?string $url = null
    ): void {
        if (!$applicant->system_notifications) {
            return;
        }

        $type = match ($status) {
            'Disetujui' => 'booking_approved',
            'Ditolak' => 'booking_rejected',
            'Perlu Revisi' => 'booking_revision',
            'Dibatalkan' => 'booking_cancelled',
            default => 'booking_new',
        };

        $role = strtolower((string) $applicant->role);
        $targetRouteName = $role === 'pegawai' ? 'pegawai.bookings' : 'borrower.bookings';

        if ($bookingOrEventName instanceof Booking) {
            $meta = self::buildBookingMetadata($bookingOrEventName);
            $code = $meta['submission_code'];
            $eventName = $meta['event_name'];
            $auditoriumName = $meta['auditorium_name'];
            $bookingDate = $meta['booking_date'];

            $title = "{$code} · {$status}";
            $message = "{$eventName} · {$auditoriumName} · {$bookingDate}";
            if (!empty(trim((string) $note))) {
                $message .= ' — ' . trim((string) $note);
            }

            $resolvedUrl = $url
                ? url($url)
                : route($targetRouteName, [
                    'booking_id' => $bookingOrEventName->id,
                    'q' => $code,
                ]);
        } else {
            $meta = [];
            $title = "Status Pengajuan: {$status}";
            $message = "Pengajuan kegiatan \"{$bookingOrEventName}\" berstatus {$status}.";
            if (!empty(trim((string) $note))) {
                $message .= ' Catatan: ' . trim((string) $note);
            }
            $resolvedUrl = $url ? url($url) : route($targetRouteName);
        }

        $applicant->notify(new SipaduActivityNotification(
            type: $type,
            title: $title,
            message: $message,
            url: $resolvedUrl,
            meta: $meta
        ));
    }

    /* Notifikasi ke seluruh Admin saat ada pengajuan baru masuk */
    public static function notifyAdminsNewBooking(
        Booking|string $bookingOrApplicantName,
        ?string $eventName = null,
        ?string $url = null
    ): void {
        $admins = User::where('role', 'admin')
            ->where('system_notifications', true)
            ->get();

        if ($admins->isEmpty()) {
            return;
        }

        if ($bookingOrApplicantName instanceof Booking) {
            $meta = self::buildBookingMetadata($bookingOrApplicantName);
            $code = $meta['submission_code'];
            $applicantName = $bookingOrApplicantName->user->name ?? 'Peminjam';
            $resolvedEventName = $meta['event_name'];
            $auditoriumName = $meta['auditorium_name'];
            $bookingDate = $meta['booking_date'];

            $title = "Pengajuan Baru · {$code}";
            $message = "{$resolvedEventName} · {$auditoriumName} · {$bookingDate} (Oleh {$applicantName})";
            $resolvedUrl = $url
                ? url($url)
                : route('admin.bookings', [
                    'booking_id' => $bookingOrApplicantName->id,
                    'q' => $code,
                ]);
        } else {
            $meta = [];
            $title = 'Pengajuan Peminjaman Baru';
            $message = "{$bookingOrApplicantName} mengajukan peminjaman untuk kegiatan \"" . ($eventName ?? 'Kegiatan') . '".';
            $resolvedUrl = $url ? url($url) : route('admin.bookings');
        }

        Notification::send($admins, new SipaduActivityNotification(
            type: 'booking_new',
            title: $title,
            message: $message,
            url: $resolvedUrl,
            meta: $meta
        ));
    }

    /* Notifikasi ke pengguna saat profil atau role akun diubah oleh Admin */
    public static function notifyUserAccountUpdated(
        User $targetUser,
        string $detailMessage = 'Data akun atau hak akses Anda telah diperbarui oleh Admin.'
    ): void {
        if (!$targetUser->system_notifications) {
            return;
        }

        $targetUser->notify(new SipaduActivityNotification(
            type: 'user_updated',
            title: 'Pembaruan Data Akun',
            message: $detailMessage,
            url: url('/dashboard')
        ));
    }
}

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
        if (!empty($booking->submission_code)) {
            return strtoupper(trim((string) $booking->submission_code));
        }

        return 'SPD-' . str_pad((int) $booking->id, 4, '0', STR_PAD_LEFT);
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

    /**
     * Memetakan status atau kategori notifikasi ke badge label pill.
     *
     * @return array{label: string, variant: string}
     */
    public static function resolveBadge(string $key, ?string $customLabel = null): array
    {
        $normalized = strtolower(trim($key));

        $map = [
            'pending'          => ['label' => 'Pending', 'variant' => 'pending'],
            'menunggu'         => ['label' => 'Pending', 'variant' => 'pending'],
            'disetujui'        => ['label' => 'Disetujui', 'variant' => 'approved'],
            'approved'         => ['label' => 'Disetujui', 'variant' => 'approved'],
            'booking_approved' => ['label' => 'Disetujui', 'variant' => 'approved'],
            'ditolak'          => ['label' => 'Ditolak', 'variant' => 'rejected'],
            'rejected'         => ['label' => 'Ditolak', 'variant' => 'rejected'],
            'booking_rejected' => ['label' => 'Ditolak', 'variant' => 'rejected'],
            'perlu_revisi'     => ['label' => 'Perlu Revisi', 'variant' => 'revision'],
            'revisi'           => ['label' => 'Perlu Revisi', 'variant' => 'revision'],
            'booking_revision' => ['label' => 'Perlu Revisi', 'variant' => 'revision'],
            'dibatalkan'       => ['label' => 'Dibatalkan', 'variant' => 'cancelled'],
            'cancelled'        => ['label' => 'Dibatalkan', 'variant' => 'cancelled'],
            'booking_cancelled' => ['label' => 'Dibatalkan', 'variant' => 'cancelled'],
            'booking_new'      => ['label' => 'Pengajuan Baru', 'variant' => 'new'],
            'content_updated'  => ['label' => 'Pembaruan Konten', 'variant' => 'info'],
            'auditorium_updated' => ['label' => 'Auditorium', 'variant' => 'auditorium'],
            'user_updated'     => ['label' => 'Pembaruan Akun', 'variant' => 'account'],
            'info'             => ['label' => 'Informasi', 'variant' => 'info'],
        ];

        $resolved = $map[$normalized] ?? [
            'label'   => ucfirst(str_replace(['_', '-'], ' ', $normalized !== '' ? $normalized : 'Notifikasi')),
            'variant' => 'info',
        ];

        if ($customLabel !== null && trim($customLabel) !== '') {
            $resolved['label'] = trim($customLabel);
        }

        return $resolved;
    }

    private static function buildBookingMetadata(Booking $booking, string $statusKey, ?string $badgeLabel = null): array
    {
        $booking->loadMissing(['auditorium', 'user']);
        $badge = self::resolveBadge($statusKey, $badgeLabel);

        return [
            'booking_id'      => (int) $booking->id,
            'submission_code' => self::formatSubmissionCode($booking),
            'status_label'    => $badge['label'],
            'badge_label'     => $badge['label'],
            'badge_variant'   => $badge['variant'],
            'event_name'      => (string) ($booking->event_name ?? 'Kegiatan'),
            'auditorium_name' => (string) ($booking->auditorium->name ?? 'Auditorium'),
            'booking_date'    => self::formatBookingDate($booking),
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

        $badge = self::resolveBadge('content_updated');

        Notification::send($recipients, new SipaduActivityNotification(
            type: 'content_updated',
            title: $badge['label'] . ' · ' . $sectionTitle,
            message: 'Admin telah memperbarui informasi ' . $sectionTitle . '. Silakan periksa ketentuan terbaru sebelum mengajukan peminjaman.',
            url: url('/'),
            meta: [
                'badge_label'   => $badge['label'],
                'badge_variant' => $badge['variant'],
            ]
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

        $badge = self::resolveBadge('auditorium_updated', 'Auditorium ' . ucfirst($action));

        Notification::send($recipients, new SipaduActivityNotification(
            type: 'auditorium_updated',
            title: $badge['label'],
            message: 'Informasi fasilitas atau jadwal operasional ' . $auditoriumName . ' telah ' . $action . ' oleh Admin.',
            url: url('/dashboard'),
            meta: [
                'badge_label'   => $badge['label'],
                'badge_variant' => $badge['variant'],
            ]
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

        $type = match (strtolower(trim($status))) {
            'disetujui', 'approved'       => 'booking_approved',
            'ditolak', 'rejected'         => 'booking_rejected',
            'perlu revisi', 'perlu_revisi', 'revisi', 'revision' => 'booking_revision',
            'dibatalkan', 'cancelled'     => 'booking_cancelled',
            'pending', 'menunggu'         => 'booking_pending',
            default                       => 'booking_new',
        };

        $badge = self::resolveBadge($type, $status);
        $role = strtolower((string) $applicant->role);
        $targetRouteName = $role === 'pegawai' ? 'pegawai.bookings' : 'borrower.bookings';

        if ($bookingOrEventName instanceof Booking) {
            $meta = self::buildBookingMetadata($bookingOrEventName, $type, $badge['label']);
            $code = $meta['submission_code'];
            $eventName = $meta['event_name'];
            $auditoriumName = $meta['auditorium_name'];
            $bookingDate = $meta['booking_date'];

            $title = $badge['label'];
            $message = "{$eventName} · {$auditoriumName} · {$bookingDate}";
            if (!empty(trim((string) $note))) {
                $message .= ' — ' . trim((string) $note);
            }

            $resolvedUrl = $url
                ? url($url)
                : route($targetRouteName, [
                    'booking_id' => $bookingOrEventName->id,
                    'q'          => $code,
                ]);
        } else {
            $meta = [
                'badge_label'   => $badge['label'],
                'badge_variant' => $badge['variant'],
            ];
            $title = $badge['label'];
            $message = "Pengajuan kegiatan \"{$bookingOrEventName}\" berstatus {$badge['label']}.";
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

        $badge = self::resolveBadge('booking_new', 'Pending');

        if ($bookingOrApplicantName instanceof Booking) {
            $meta = self::buildBookingMetadata($bookingOrApplicantName, 'booking_new', $badge['label']);
            $code = $meta['submission_code'];
            $applicantName = $bookingOrApplicantName->user->name ?? 'Peminjam';
            $resolvedEventName = $meta['event_name'];
            $auditoriumName = $meta['auditorium_name'];
            $bookingDate = $meta['booking_date'];

            $title = $badge['label'];
            $message = "{$resolvedEventName} · {$auditoriumName} · {$bookingDate} (Oleh {$applicantName})";
            $resolvedUrl = $url
                ? url($url)
                : route('admin.bookings', [
                    'booking_id' => $bookingOrApplicantName->id,
                    'q'          => $code,
                ]);
        } else {
            $meta = [
                'badge_label'   => $badge['label'],
                'badge_variant' => $badge['variant'],
            ];
            $title = $badge['label'];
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

        $badge = self::resolveBadge('user_updated');

        $targetUser->notify(new SipaduActivityNotification(
            type: 'user_updated',
            title: $badge['label'],
            message: $detailMessage,
            url: url('/dashboard'),
            meta: [
                'badge_label'   => $badge['label'],
                'badge_variant' => $badge['variant'],
            ]
        ));
    }
}

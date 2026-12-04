<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\SipaduActivityNotification;
use Illuminate\Support\Facades\Notification;

class SipaduNotificationService
{
    /* Notifikasi saat Admin memperbarui konten informasi (Alur, SOP, FAQ, Kontak) */
    public static function notifyContentUpdated(string $sectionTitle, ?int $actorId = null): void
    {
        $recipients = User::query()
            ->where('system_notifications', true)
            ->when($actorId, fn ($q) => $q->where('id', '!=', $actorId))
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
            ->when($actorId, fn ($q) => $q->where('id', '!=', $actorId))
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
    public static function notifyBookingDecision(User $applicant, string $eventName, string $status, ?string $note = null, string $url = '/riwayat'): void
    {
        $type = match ($status) {
            'Disetujui'    => 'booking_approved',
            'Ditolak'      => 'booking_rejected',
            'Perlu Revisi' => 'booking_revision',
            'Dibatalkan'   => 'booking_cancelled',
            default        => 'booking_new',
        };

        $message = "Pengajuan kegiatan \"{$eventName}\" berstatus {$status}.";
        if (!empty($note)) {
            $message .= " Catatan: {$note}";
        }

        if (!$applicant->system_notifications) {
            return;
        }

        $applicant->notify(new SipaduActivityNotification(
            type: $type,
            title: "Status Pengajuan: {$status}",
            message: $message,
            url: url($url)
        ));
    }

    /* Notifikasi ke seluruh Admin saat ada pengajuan baru masuk */
    public static function notifyAdminsNewBooking(string $applicantName, string $eventName, string $url = '/admin/pengajuan'): void
    {
        $admins = User::where('role', 'admin')->where('system_notifications', true)->get();
        if ($admins->isEmpty()) {
            return;
        }

        Notification::send($admins, new SipaduActivityNotification(
            type: 'booking_new',
            title: 'Pengajuan Peminjaman Baru',
            message: "{$applicantName} mengajukan peminjaman untuk kegiatan \"{$eventName}\".",
            url: url($url)
        ));
    }

    /* Notifikasi ke pengguna saat profil atau role akun diubah oleh Admin */
    public static function notifyUserAccountUpdated(User $targetUser, string $detailMessage = 'Data akun atau hak akses Anda telah diperbarui oleh Admin.'): void
    {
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
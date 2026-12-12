<?php

namespace App\Providers;

use App\Database\SipaduPostgresConnection;
use App\Models\Booking;
use App\Models\BookingHistory;
use Illuminate\Database\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Kirim boolean ke PostgreSQL sebagai boolean (bukan integer) agar where('is_active', true) tidak error.
        Connection::resolverFor('pgsql', function ($connection, $database, $prefix, $config) {
            return new SipaduPostgresConnection($connection, $database, $prefix, $config);
        });
    }

    public function boot(): void
    {
        if (! $this->app->environment('local')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.panel', function ($view) {
            $user = Auth::user();
            if (!$user) {
                $view->with([
                    'topbarNotifications' => collect(),
                    'unreadNotificationCount' => 0,
                ]);
                return;
            }

            $systemNotificationsEnabled = (bool) ($user->system_notifications ?? true);
            $notificationsEnabledAt = $user->system_notifications_enabled_at
                ? Carbon::parse($user->system_notifications_enabled_at)
                : null;

            // Notifikasi hanya untuk kejadian setelah akun dibuat (akun baru tidak menerima pembaruan lama)
            // dan setelah notifikasi sistem diaktifkan.
            $accountCreatedAt = $user->created_at ? Carbon::parse($user->created_at) : null;
            $notificationsSince = ($accountCreatedAt && (!$notificationsEnabledAt || $accountCreatedAt->gt($notificationsEnabledAt)))
                ? $accountCreatedAt
                : $notificationsEnabledAt;

            $notificationStates = Schema::hasTable('user_notification_states')
                ? DB::table('user_notification_states')
                ->where('user_id', $user->id)
                ->get()
                ->keyBy('notification_id')
                : collect();

            $readIds = $notificationStates
                ->filter(fn($state) => !empty($state->read_at))
                ->keys()
                ->map('strval')
                ->all();

            $deletedIds = $notificationStates
                ->filter(fn($state) => !empty($state->deleted_at) && $state->notification_id !== '__all__')
                ->keys()
                ->map('strval')
                ->all();

            $clearedAt = optional($notificationStates->get('__all__'))->deleted_at
                ? Carbon::parse($notificationStates->get('__all__')->deleted_at)->timestamp
                : null;

            $formatBookingCode = static function ($booking): string {
                return !empty($booking->submission_code)
                    ? (string) $booking->submission_code
                    : 'SPD-' . str_pad((int) $booking->id, 4, '0', STR_PAD_LEFT);
            };

            $formatEventDate = static function ($booking): string {
                $rawDate = $booking->booking_date ?? $booking->event_date ?? $booking->date ?? $booking->start_date ?? null;
                if (empty($rawDate)) {
                    return 'Tanggal belum ditentukan';
                }

                try {
                    return Carbon::parse($rawDate)->locale('id')->translatedFormat('d M Y');
                } catch (\Throwable) {
                    return (string) $rawDate;
                }
            };

            $role = strtolower((string) $user->role);
            $notifications = collect();

            if ($systemNotificationsEnabled && $role === 'admin') {
                // Notifikasi Admin: Pengajuan baru berstatus Pending
                $pendingBookings = Booking::with(['user', 'auditorium'])
                    ->where('status', 'Pending')
                    ->when($notificationsSince, fn($q) => $q->where('updated_at', '>=', $notificationsSince))
                    ->latest('updated_at')
                    ->take(15)
                    ->get();

                foreach ($pendingBookings as $booking) {
                    $code = $formatBookingCode($booking);
                    $notifId = 'admin-booking-' . $booking->id . '-' . ($booking->updated_at?->timestamp ?? 0);

                    $borrowerName = $booking->user->name ?? 'Peminjam';
                    $eventName = $booking->event_name ?? 'Kegiatan';
                    $auditoriumName = $booking->auditorium->name ?? 'Auditorium';
                    $eventDate = $formatEventDate($booking);

                    $notifications->push([
                        'id' => $notifId,
                        'booking_id' => (int) $booking->id,
                        'code' => $code,
                        'event_name' => $eventName,
                        'auditorium_name' => $auditoriumName,
                        'booking_date' => $eventDate,
                        'borrower_name' => $borrowerName,
                        'type' => 'pengajuan',
                        'icon' => 'calendar-plus',
                        'title' => "Pengajuan Baru ({$code})",
                        'message' => "{$eventName} · {$auditoriumName} · {$eventDate}",
                        'time' => $booking->updated_at ?? $booking->created_at,
                        'url' => route('admin.bookings', [
                            'booking_id' => $booking->id,
                            'q' => $code,
                        ]),
                        'is_read' => in_array($notifId, $readIds, true),
                    ]);
                }
            } elseif ($systemNotificationsEnabled) {
                // Notifikasi Peminjam (Mahasiswa / Pegawai): Perubahan status & catatan admin
                $bookingRoute = $role === 'pegawai'
                    ? 'pegawai.bookings'
                    : 'borrower.bookings';

                $histories = BookingHistory::with(['booking.auditorium'])
                    ->whereHas('booking', fn($q) => $q->where('user_id', $user->id))
                    ->when($notificationsSince, fn($q) => $q->where('created_at', '>=', $notificationsSince))
                    ->latest('created_at')
                    ->take(15)
                    ->get();

                foreach ($histories as $history) {
                    $booking = $history->booking;
                    if (!$booking) {
                        continue;
                    }

                    $code = $formatBookingCode($booking);
                    $status = (string) ($history->to_status ?? $booking->status);
                    $statusSlug = Str::slug($status) ?: 'info';
                    $notifId = 'user-history-' . $history->id;

                    $icon = match (strtolower(trim($status))) {
                        'disetujui' => 'check-circle-2',
                        'ditolak' => 'x-circle',
                        'perlu revisi' => 'file-edit',
                        'dibatalkan' => 'ban',
                        'pending', 'menunggu' => 'clock-3',
                        default => 'bell-ring',
                    };

                    $eventName = $booking->event_name ?? 'Kegiatan';
                    $auditoriumName = $booking->auditorium->name ?? 'Auditorium';
                    $eventDate = $formatEventDate($booking);
                    $notePreview = trim((string) ($history->note ?? ''));

                    $baseSummary = "{$eventName} · {$auditoriumName} · {$eventDate}";
                    $detailText = $notePreview !== ''
                        ? "{$baseSummary} — {$notePreview}"
                        : $baseSummary;

                    $notifications->push([
                        'id' => $notifId,
                        'booking_id' => (int) $booking->id,
                        'code' => $code,
                        'event_name' => $eventName,
                        'auditorium_name' => $auditoriumName,
                        'booking_date' => $eventDate,
                        'status_label' => $status,
                        'type' => $statusSlug,
                        'icon' => $icon,
                        'title' => "{$code} · {$status}",
                        'message' => $detailText,
                        'time' => $history->created_at,
                        'url' => route($bookingRoute, [
                            'booking_id' => $booking->id,
                            'q' => $code,
                        ]),
                        'is_read' => in_array($notifId, $readIds, true),
                    ]);
                }
            }

            // Gabungkan pembaruan konten, auditorium, status ruangan, & akun dari Admin
            $defaultGuideUrl = match ($role) {
                'admin' => route('admin.dashboard'),
                'pegawai' => route('pegawai.guides'),
                default => route('borrower.guides'),
            };

            $broadcasts = collect($systemNotificationsEnabled ? Cache::get('sipadu_admin_broadcasts', []) : [])
                ->filter(function ($item) use ($user, $role, $notificationsSince) {
                    if (!is_array($item) || empty($item['id'])) {
                        return false;
                    }

                    if ($notificationsSince && !empty($item['created_at']) && Carbon::parse($item['created_at'])->lt($notificationsSince)) {
                        return false;
                    }

                    $targetUserId = $item['user_id'] ?? null;
                    if ($targetUserId !== null && (int) $targetUserId !== (int) $user->id) {
                        return false;
                    }

                    $actorId = $item['actor_id'] ?? null;
                    if ($actorId !== null && (int) $actorId === (int) $user->id) {
                        return false;
                    }

                    $roles = array_map('strtolower', (array) ($item['roles'] ?? ['mahasiswa', 'pegawai', 'admin']));
                    return in_array($role, $roles, true);
                })
                ->map(function ($item) use ($readIds, $role, $defaultGuideUrl) {
                    $notifId = (string) $item['id'];
                    $time = isset($item['created_at']) ? Carbon::parse($item['created_at']) : now();

                    $resolvedUrl = match ($item['route_key'] ?? '') {
                        'guides' => $role === 'admin'
                            ? route('admin.contents')
                            : ($role === 'pegawai' ? route('pegawai.guides') : route('borrower.guides')),
                        'dashboard' => $role === 'admin'
                            ? route('admin.auditoriums')
                            : ($role === 'pegawai' ? route('pegawai.dashboard') : route('borrower.dashboard')),
                        'profile' => $role === 'admin'
                            ? route('admin.profile')
                            : ($role === 'pegawai' ? route('pegawai.profile') : route('borrower.profile')),
                        default => $item['url'] ?? $defaultGuideUrl,
                    };

                    return [
                        'id' => $notifId,
                        'booking_id' => $item['booking_id'] ?? null,
                        'code' => $item['code'] ?? null,
                        'event_name' => $item['event_name'] ?? null,
                        'auditorium_name' => $item['auditorium_name'] ?? null,
                        'booking_date' => $item['booking_date'] ?? null,
                        'type' => Str::slug((string) ($item['type'] ?? 'info')) ?: 'info',
                        'icon' => (string) ($item['icon'] ?? 'megaphone'),
                        'title' => (string) ($item['title'] ?? 'Pembaruan Sistem'),
                        'message' => (string) ($item['message'] ?? ''),
                        'time' => $time,
                        'url' => $resolvedUrl,
                        'is_read' => in_array($notifId, $readIds, true),
                    ];
                });

            $notifications = $notifications
                ->concat($broadcasts)
                ->reject(function ($item) use ($deletedIds, $clearedAt) {
                    $id = (string) ($item['id'] ?? '');
                    if ($id !== '' && in_array($id, $deletedIds, true)) {
                        return true;
                    }

                    if ($clearedAt && isset($item['time']) && $item['time'] instanceof \DateTimeInterface) {
                        if ($item['time']->getTimestamp() <= (int) $clearedAt) {
                            return true;
                        }
                    }

                    return false;
                })
                ->sortByDesc('time')
                ->values();

            $unreadCount = $notifications->where('is_read', false)->count();

            $view->with([
                'topbarNotifications' => $notifications,
                'unreadNotificationCount' => $unreadCount,
            ]);
        });
    }
}

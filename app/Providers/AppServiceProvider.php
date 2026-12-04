<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\BookingHistory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.panel', function ($view) {
            $user = Auth::user();
            if (!$user) {
                $view->with([
                    'topbarNotifications' => collect(),
                    'unreadNotificationCount' => 0,
                ]);
                return;
            }

            $systemNotificationsEnabled = (bool) $user->system_notifications;
            $notificationsEnabledAt = $user->system_notifications_enabled_at;

            $notificationStates = DB::table('user_notification_states')
                ->where('user_id', $user->id)
                ->get()
                ->keyBy('notification_id');
            $readIds = $notificationStates->filter(fn ($state) => !empty($state->read_at))->keys()->map('strval')->all();
            $deletedIds = $notificationStates->filter(fn ($state) => !empty($state->deleted_at) && $state->notification_id !== '__all__')->keys()->map('strval')->all();
            $clearedAt = optional($notificationStates->get('__all__'))->deleted_at
                ? Carbon::parse($notificationStates->get('__all__')->deleted_at)->timestamp
                : null;
            $role = strtolower((string) $user->role);

            $notifications = collect();

            if ($systemNotificationsEnabled && $notificationsEnabledAt && $role === 'admin') {
                // Notifikasi Admin: Pengajuan baru berstatus Pending
                $pendingBookings = Booking::with(['user', 'auditorium'])
                    ->where('status', 'Pending')
                    ->when($notificationsEnabledAt, fn ($q) => $q->where('updated_at', '>=', $notificationsEnabledAt))
                    ->latest('updated_at')
                    ->take(10)
                    ->get();

                foreach ($pendingBookings as $booking) {
                    $code = 'SPD-' . str_pad((int) $booking->id, 4, '0', STR_PAD_LEFT);
                    $notifId = 'admin-booking-' . $booking->id . '-' . $booking->updated_at?->timestamp;

                    $notifications->push([
                        'id' => $notifId,
                        'type' => 'pengajuan',
                        'icon' => 'calendar-plus',
                        'title' => "Pengajuan Baru ({$code})",
                        'message' => ($booking->user->name ?? 'Peminjam') . " mengajukan {$booking->event_name} di " . ($booking->auditorium->name ?? 'Auditorium') . '.',
                        'time' => $booking->updated_at,
                        'url' => route('admin.bookings', ['q' => $code]),
                        'is_read' => in_array($notifId, $readIds, true),
                    ]);
                }
            } elseif ($systemNotificationsEnabled && $notificationsEnabledAt) {
                // Notifikasi Peminjam (Mahasiswa / Dosen & Tendik): Perubahan status & catatan admin
                $bookingRoute = $role === 'pegawai'
                    ? 'pegawai.bookings'
                    : 'borrower.bookings';

                $histories = BookingHistory::with(['booking.auditorium'])
                    ->whereHas('booking', fn ($q) => $q->where('user_id', $user->id))
                    ->when($notificationsEnabledAt, fn ($q) => $q->where('created_at', '>=', $notificationsEnabledAt))
                    ->latest('created_at')
                    ->take(12)
                    ->get();

                foreach ($histories as $history) {
                    $booking = $history->booking;
                    if (!$booking) {
                        continue;
                    }

                    $code = 'SPD-' . str_pad((int) $booking->id, 4, '0', STR_PAD_LEFT);
                    $status = (string) ($history->to_status ?? $booking->status);
                    $notifId = 'user-history-' . $history->id;

                    $icon = match (strtolower(trim($status))) {
                        'disetujui' => 'check-circle-2',
                        'ditolak' => 'x-circle',
                        'perlu revisi' => 'file-edit',
                        'dibatalkan' => 'ban',
                        default => 'bell-ring',
                    };

                    $notePreview = trim((string) ($history->note ?? ''));
                    $detailText = $notePreview !== ''
                        ? $notePreview
                        : "Status pengajuan {$booking->event_name} diperbarui menjadi {$status}.";

                    $notifications->push([
                        'id' => $notifId,
                        'type' => strtolower(trim($status)),
                        'icon' => $icon,
                        'title' => "{$code} · {$status}",
                        'message' => $detailText,
                        'time' => $history->created_at,
                        'url' => route($bookingRoute, ['q' => $code]),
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
                ->filter(function ($item) use ($user, $role, $notificationsEnabledAt) {
                    if (!is_array($item) || empty($item['id'])) {
                        return false;
                    }

                    if (!$notificationsEnabledAt || empty($item['created_at']) || Carbon::parse($item['created_at'])->lt($notificationsEnabledAt)) {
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
                        'type' => (string) ($item['type'] ?? 'info'),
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
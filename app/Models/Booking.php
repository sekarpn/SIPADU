<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Booking extends Model
{
    public const STATUS_PENDING = 'Pending';
    public const STATUS_CANCELLED = 'Dibatalkan';

    public const EXPIRED_PENDING_NOTE = '[Pengajuan otomatis dibatalkan karena sudah kedaluwarsa (melewati tanggal kegiatan). Silakan cari tanggal lain.]';

    protected $fillable = [
        'user_id',
        'auditorium_id',
        'event_name',
        'event_description',
        'organization',
        'pic_name',
        'pic_phone',
        'booking_date',
        'start_time',
        'end_time',
        'surat_path',
        'surat_number',
        'surat_date',
        'proposal_path',
        'status',
        'admin_note',
        'applicant_role',
        'applicant_identifier',
        'applicant_faculty',
        'applicant_program',
        'applicant_unit',
        'applicant_position',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function auditorium()
    {
        return $this->belongsTo(Auditorium::class);
    }

    public function histories()
    {
        return $this->hasMany(BookingHistory::class);
    }

    public function getSessionDisplayAttribute(): string
    {
        if (blank($this->start_time) || blank($this->end_time)) {
            return '-';
        }

        $startRaw = Carbon::parse((string) $this->start_time)->format('H:i');
        $endRaw = Carbon::parse((string) $this->end_time)->format('H:i');
        $startDot = str_replace(':', '.', $startRaw);
        $endDot = str_replace(':', '.', $endRaw);

        $sessions = config('booking_sessions.sessions', []);
        $sessionLabel = null;

        if (is_array($sessions)) {
            foreach ($sessions as $key => $session) {
                $cfgStart = filled($session['start'] ?? null)
                    ? Carbon::parse((string) $session['start'])->format('H:i')
                    : null;
                $cfgEnd = filled($session['end'] ?? null)
                    ? Carbon::parse((string) $session['end'])->format('H:i')
                    : null;

                if ($startRaw === $cfgStart && $endRaw === $cfgEnd) {
                    $sessionLabel = $session['label'] ?? $session['name'] ?? match (strtolower((string) $key)) {
                        'pagi', 'sesi_pagi' => 'Sesi Pagi',
                        'siang', 'sesi_siang' => 'Sesi Siang',
                        'fullday', 'full_day', 'full-day' => 'Fullday',
                        default => null,
                    };
                    break;
                }
            }
        }

        if (!$sessionLabel) {
            [$startHour, $startMin] = array_map('intval', explode(':', $startRaw));
            [$endHour, $endMin] = array_map('intval', explode(':', $endRaw));
            $startTotalMinutes = ($startHour * 60) + $startMin;
            $endTotalMinutes = ($endHour * 60) + $endMin;

            if ($startTotalMinutes < 720 && $endTotalMinutes > 780) {
                $sessionLabel = $sessions['fullday']['label']
                    ?? $sessions['full_day']['label']
                    ?? 'Fullday';
            } elseif ($startTotalMinutes < 720) {
                $sessionLabel = $sessions['pagi']['label']
                    ?? $sessions['sesi_pagi']['label']
                    ?? 'Sesi Pagi';
            } else {
                $sessionLabel = $sessions['siang']['label']
                    ?? $sessions['sesi_siang']['label']
                    ?? 'Sesi Siang';
            }
        }

        return "{$sessionLabel} ({$startDot}–{$endDot})";
    }

    public static function cancelExpiredPendingBookings(): int
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        $expiredBookings = self::query()
            ->where('status', self::STATUS_PENDING)
            ->whereDate('booking_date', '<', $today)
            ->get();

        $updatedCount = 0;

        foreach ($expiredBookings as $booking) {
            $oldStatus = $booking->status;

            $booking->update([
                'status' => self::STATUS_CANCELLED,
                'admin_note' => filled($booking->admin_note)
                    ? trim($booking->admin_note) . "\n\n" . self::EXPIRED_PENDING_NOTE
                    : self::EXPIRED_PENDING_NOTE,
            ]);

            if (class_exists(BookingHistory::class)) {
                BookingHistory::create([
                    'booking_id' => $booking->id,
                    'admin_id' => null,
                    'from_status' => $oldStatus,
                    'to_status' => self::STATUS_CANCELLED,
                    'note' => self::EXPIRED_PENDING_NOTE,
                ]);
            }

            $updatedCount++;
        }

        return $updatedCount;
    }
}
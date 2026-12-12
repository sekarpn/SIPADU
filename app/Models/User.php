<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'nim_nip',
        'phone',
        'profile_photo_path',
        'password',
        'role',
        'faculty',
        'study_program',
        'employee_unit',
        'position',
        'system_notifications',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'system_notifications' => 'boolean',
            'is_active' => 'boolean',
            'system_notifications_enabled_at' => 'datetime',
        ];
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        return \App\Support\Media::url($this->profile_photo_path);
    }

    public function isActive(): bool
    {
        // null dianggap aktif (kolom belum ada / data lama).
        return $this->is_active === null || (bool) $this->is_active;
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function hasCompleteProfile(): bool
    {
        $role = strtolower((string) ($this->role ?? 'mahasiswa'));

        if (trim((string) $this->name) === '' || trim((string) $this->email) === '') {
            return false;
        }

        if ($role === 'admin') {
            return true;
        }

        // Mahasiswa & Pegawai wajib mengisi nomor telepon dan NIM/NIP
        if (trim((string) $this->phone) === '' || trim((string) $this->nim_nip) === '') {
            return false;
        }

        if ($role === 'pegawai') {
            return trim((string) $this->employee_unit) !== ''
                && trim((string) $this->position) !== '';
        }

        // Mahasiswa
        return trim((string) $this->faculty) !== ''
            && trim((string) $this->study_program) !== '';
    }
}
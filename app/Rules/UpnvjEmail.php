<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Aturan format email institusi UPNVJ.
 *
 * - Mahasiswa : @mahasiswa.upnvj.ac.id, bagian depan hanya angka, maks 10 digit
 *               (contoh: 1234567890@mahasiswa.upnvj.ac.id).
 * - Pegawai   : @upnvj.ac.id, bagian depan wajib mengandung huruf, boleh angka
 *               dan titik, tidak boleh full angka (contoh: budi.gunawan@upnvj.ac.id).
 *
 * $role:
 *   null        -> role ditentukan otomatis dari domain (dipakai saat registrasi)
 *   'mahasiswa' -> wajib format mahasiswa
 *   'pegawai'   -> wajib format pegawai
 *   'admin'     -> tidak dibatasi
 */
class UpnvjEmail implements ValidationRule
{
    public const STUDENT_DOMAIN = '@mahasiswa.upnvj.ac.id';
    public const EMPLOYEE_DOMAIN = '@upnvj.ac.id';

    public function __construct(private ?string $role = null) {}

    public static function roleFromEmail(string $email): ?string
    {
        $email = strtolower(trim($email));

        if (str_ends_with($email, self::STUDENT_DOMAIN)) {
            return 'mahasiswa';
        }

        if (str_ends_with($email, self::EMPLOYEE_DOMAIN)) {
            return 'pegawai';
        }

        return null;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->role === 'admin') {
            return;
        }

        $email = strtolower(trim((string) $value));
        $role = $this->role ?? self::roleFromEmail($email);

        if ($role === null) {
            $fail('Gunakan email UPNVJ yang valid.');
            return;
        }

        if ($role === 'mahasiswa') {
            if (!str_ends_with($email, self::STUDENT_DOMAIN)) {
                $fail('Domain Email mahasiswa tidak valid.');
                return;
            }

            $local = substr($email, 0, -strlen(self::STUDENT_DOMAIN));

            if (!preg_match('/^[0-9]{1,10}$/', $local)) {
                $fail('DEmail mahasiswa tidak valid).');
            }

            return;
        }

        // Pegawai
        if (!str_ends_with($email, self::EMPLOYEE_DOMAIN) || str_ends_with($email, self::STUDENT_DOMAIN)) {
            $fail('Domain Email tidak valid.');
            return;
        }

        $local = substr($email, 0, -strlen(self::EMPLOYEE_DOMAIN));

        // Wajib ada huruf, boleh angka & titik, titik tidak di awal/akhir/berurutan.
        if (!preg_match('/^(?=.*[a-z])[a-z0-9]+(\.[a-z0-9]+)*$/', $local)) {
            $fail('Email pegawai tidak valid.');
        }
    }
}

<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Helper untuk file media (foto auditorium, foto profil).
 * Disk dipilih lewat config('filesystems.media_disk'): 'neon' (S3) bila bucket diisi, selain itu 'public'.
 */
class Media
{
    public static function disk(): string
    {
        return (string) config('filesystems.media_disk', 'public');
    }

    public static function documentsDisk(): string
    {
        return (string) config('filesystems.documents_disk', 'local');
    }

    public static function cleanPath(?string $path): string
    {
        $path = str_replace('\\', '/', trim((string) $path));

        return ltrim((string) preg_replace('#^(public/|storage/)#', '', $path), '/');
    }

    public static function url(?string $path): ?string
    {
        $raw = trim((string) $path);

        if ($raw === '') {
            return null;
        }

        if (Str::startsWith($raw, ['http://', 'https://', 'data:'])) {
            return $raw;
        }

        $clean = self::cleanPath($raw);

        if ($clean === '') {
            return null;
        }

        if (self::disk() === 'public') {
            return asset('storage/' . $clean);
        }

        return route('media.show', ['path' => $clean]);
    }
}

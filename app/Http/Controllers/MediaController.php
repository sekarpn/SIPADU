<?php

namespace App\Http\Controllers;

use App\Support\Media;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToReadFile;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    private const ALLOWED_PREFIXES = ['auditoriums/', 'profile-photos/'];

    // Hanya gambar raster. SVG sengaja tidak diizinkan (bisa memuat script).
    private const MIME_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'avif' => 'image/avif',
    ];

    public function show(string $path): Response
    {
        $path = Media::cleanPath($path);

        abort_if($path === '' || str_contains($path, '..'), 404);
        abort_unless(
            collect(self::ALLOWED_PREFIXES)->contains(fn(string $prefix) => str_starts_with($path, $prefix)),
            404
        );

        // Content-Type ditentukan dari ekstensi, jadi tidak perlu request HEAD ke bucket
        // (sebelumnya exists() + mimeType() + size() = 3 request tambahan sebelum membaca file).
        $mime = self::MIME_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
        abort_if($mime === null, 404);

        $diskName = Media::disk();

        try {
            $stream = Storage::disk($diskName)->readStream($path);
        } catch (UnableToReadFile $e) {
            // File tidak ada di bucket, atau bucket menolak akses. Pesan asli dicatat di Runtime Logs.
            Log::error('Media gagal dibaca dari storage', [
                'disk' => $diskName,
                'path' => $path,
                'error' => $e->getMessage(),
                'previous' => $e->getPrevious()?->getMessage(),
            ]);

            abort(404);
        } catch (\Throwable $e) {
            Log::error('Media error saat mengakses storage', [
                'disk' => $diskName,
                'path' => $path,
                'class' => $e::class,
                'error' => $e->getMessage(),
            ]);

            // 502 (bukan 404) supaya masalah koneksi/kredensial bisa dibedakan dari file yang memang tidak ada.
            abort(502, 'Penyimpanan media tidak dapat diakses.');
        }

        abort_unless(is_resource($stream), 404);

        return response()->stream(function () use ($stream) {
            fpassthru($stream);

            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

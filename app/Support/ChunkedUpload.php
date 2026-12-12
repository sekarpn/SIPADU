<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Upload bertahap (chunk). Vercel membatasi body request ±4,5 MB, sehingga file
 * sampai 5 MB dikirim dalam beberapa potongan kecil lalu digabung di server.
 * Potongan disimpan di disk dokumen agar bisa dibaca oleh instance server mana pun.
 */
class ChunkedUpload
{
    public const MAX_FILE_KB = 5120;
    public const CHUNK_KB = 1536;
    public const MAX_CHUNKS = 4; // ceil(5120 / 1536)

    public static function disk(): Filesystem
    {
        return Storage::disk(Media::documentsDisk());
    }

    public static function dir(int|string $userId, string $uploadId): string
    {
        return "upload-chunks/{$userId}/{$uploadId}";
    }
}

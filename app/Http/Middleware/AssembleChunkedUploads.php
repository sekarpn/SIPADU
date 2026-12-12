<?php

namespace App\Http\Middleware;

use App\Support\ChunkedUpload;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menggabungkan potongan upload (field "_chunked") menjadi file biasa,
 * sehingga validasi dan controller yang sudah ada tidak perlu diubah.
 */
class AssembleChunkedUploads
{
    private const FIELDS = ['surat', 'proposal', 'file', 'profile_photo', 'images[]'];

    public function handle(Request $request, Closure $next): Response
    {
        $entries = $request->request->all()['_chunked'] ?? null;

        if (!$request->user() || !is_array($entries)) {
            return $next($request);
        }

        $temps = [];
        $images = [];

        try {
            foreach (array_slice($entries, 0, 30) as $entry) {
                $field = (string) ($entry['field'] ?? '');
                $id = (string) ($entry['id'] ?? '');
                if (!in_array($field, self::FIELDS, true) || !Str::isUuid($id)) {
                    continue;
                }

                $file = $this->assemble($request->user()->id, $id, (string) ($entry['name'] ?? 'berkas'), $temps);
                if (!$file) {
                    continue;
                }

                if ($field === 'images[]') {
                    $images[] = $file;
                } else {
                    $request->files->set($field, $file);
                }
            }

            if ($images) {
                $existing = $request->files->get('images', []);
                $request->files->set('images', array_merge(is_array($existing) ? $existing : [], $images));
            }

            return $next($request);
        } finally {
            foreach ($temps as $temp) {
                @unlink($temp);
            }
        }
    }

    private function assemble(int|string $userId, string $id, string $name, array &$temps): ?UploadedFile
    {
        $disk = ChunkedUpload::disk();
        $dir = ChunkedUpload::dir($userId, $id);
        $temp = tempnam(sys_get_temp_dir(), 'sipadu');
        $temps[] = $temp;
        $out = fopen($temp, 'wb');
        $size = 0;

        for ($i = 0; $i < ChunkedUpload::MAX_CHUNKS && $disk->exists("{$dir}/{$i}"); $i++) {
            $size += fwrite($out, (string) $disk->get("{$dir}/{$i}"));
        }

        fclose($out);
        $disk->deleteDirectory($dir);

        // File di atas 5 MB tetap diteruskan agar ditolak oleh aturan validasi "max".
        if ($size === 0) {
            return null;
        }

        return new UploadedFile($temp, basename(str_replace('\\', '/', $name)), mime_content_type($temp) ?: null, UPLOAD_ERR_OK, true);
    }
}

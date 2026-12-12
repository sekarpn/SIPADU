<?php

namespace App\Http\Controllers;

use App\Support\ChunkedUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChunkUploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'upload_id' => 'required|uuid',
            'index' => 'required|integer|min:0|max:' . (ChunkedUpload::MAX_CHUNKS - 1),
            'chunk' => 'required|file|max:' . ChunkedUpload::CHUNK_KB,
        ]);

        $disk = ChunkedUpload::disk();
        $userId = $request->user()->id;

        // Bersihkan potongan lama (> 1 hari) milik pengguna ini yang tidak pernah diselesaikan.
        if ((int) $data['index'] === 0) {
            try {
                foreach ($disk->allFiles("upload-chunks/{$userId}") as $old) {
                    if ($disk->lastModified($old) < time() - 86400) {
                        $disk->delete($old);
                    }
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $saved = $request->file('chunk')->storeAs(
            ChunkedUpload::dir($userId, $data['upload_id']),
            (string) (int) $data['index'],
            \App\Support\Media::documentsDisk()
        );

        return response()->json(['ok' => (bool) $saved], $saved ? 200 : 500);
    }
}

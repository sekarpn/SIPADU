<?php

namespace App\Http\Controllers;

use App\Support\Media;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    private const ALLOWED_PREFIXES = ['auditoriums/', 'profile-photos/'];

    public function show(string $path): Response
    {
        $path = Media::cleanPath($path);

        abort_if($path === '' || str_contains($path, '..'), 404);
        abort_unless(
            collect(self::ALLOWED_PREFIXES)->contains(fn (string $prefix) => str_starts_with($path, $prefix)),
            404
        );

        $disk = Storage::disk(Media::disk());

        try {
            abort_unless($disk->exists($path), 404);

            return $disk->response($path, null, [
                'Cache-Control' => 'public, max-age=86400',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (\Throwable $e) {
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                throw $e;
            }

            report($e);
            abort(404);
        }
    }
}

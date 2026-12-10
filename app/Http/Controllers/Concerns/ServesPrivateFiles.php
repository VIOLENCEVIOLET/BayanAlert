<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

trait ServesPrivateFiles
{
    protected function servePrivateImage(?string $path): BinaryFileResponse
    {
        abort_unless($path, 404);

        $file = Storage::disk('local')->path($path);
        abort_unless(is_file($file), 404);

        $mime = mime_content_type($file) ?: 'application/octet-stream';
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file($file, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

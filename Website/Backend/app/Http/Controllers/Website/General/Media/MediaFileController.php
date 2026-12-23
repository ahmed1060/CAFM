<?php

namespace App\Http\Controllers\Website\General\Media;

use App\Http\Controllers\Controller;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves private attachments (P1-13). The route only answers links whose
 * signature and expiry are valid, and links are issued only inside responses
 * for records the user may already read.
 */
class MediaFileController extends Controller
{
    public function show(Request $request): StreamedResponse
    {
        $path = $request->query('path');

        if (! is_string($path) || ! MediaService::isPrivateMediaPath($path)) {
            abort(404);
        }

        $disk = Storage::disk(MediaService::PRIVATE_DISK);
        if (! $disk->exists($path)) {
            abort(404);
        }

        return $disk->response($path, basename($path), [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ], 'inline');
    }
}

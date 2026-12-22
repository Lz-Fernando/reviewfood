<?php

namespace App\Http\Controllers;

use App\Services\StorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    private const ALLOWED_DISKS = [
        StorageService::DEFAULT_DISK,
    ];

    public function show(Request $request, string $disk, string $path): StreamedResponse
    {
        if (! in_array($disk, self::ALLOWED_DISKS, true)) {
            abort(404);
        }

        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_starts_with($path, '\\')) {
            abort(404);
        }

        $signedUid = $request->query('uid');
        if (is_string($signedUid) && $signedUid !== '' && $signedUid !== (string) $request->user()->id) {
            abort(403);
        }

        if (! Storage::disk($disk)->exists($path)) {
            abort(404);
        }

        return Storage::disk($disk)->response($path, null, [
            'Cache-Control' => 'private, max-age=900',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves twibbon frames and the mentee's own generated twibbon through the app (QA crawl 2026-12-08): they were linked
 * to /storage on APP_URL, which breaks without `storage:link` (403/404), the same problem ScholarshipMediaController
 * solved for scholarship images. Frames are shared; a result (twibbon/results/{user}-{application}-{random}.png) is only
 * served to its owner.
 */
class TwibbonMediaController extends Controller
{
    /**
     * Paths the route serves: one PNG/JPEG/WebP file in the frame or result folder.
     */
    public const SERVED_PATH = '#^twibbon/(templates|results)/[A-Za-z0-9._-]+\.(png|jpe?g|webp)$#i';

    /**
     * Content types per extension.
     *
     * @var array<string, string>
     */
    private const TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];

    /**
     * Return the image, or 404 for an unknown path, a missing file, or someone else's result.
     *
     * @param  string  $path  Path on the public disk, e.g. twibbon/templates/default.png.
     * @return Response The file response.
     */
    public function __invoke(Request $request, string $path): Response
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        abort_if(str_contains($path, '..') || preg_match(self::SERVED_PATH, $path) !== 1 || ! isset(self::TYPES[$extension]), 404);

        if (str_starts_with($path, 'twibbon/results/')) {
            abort_unless(str_starts_with(basename($path), $request->user()?->id.'-'), 404);
        }

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        $headers = ['Content-Type' => self::TYPES[$extension], 'Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff'];

        if (config('filesystems.disks.public.driver') === 'local') {
            return new BinaryFileResponse($disk->path($path), 200, $headers, false, null, true, true);
        }

        return $disk->response($path, basename($path), $headers);
    }
}

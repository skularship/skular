<?php

namespace App\Http\Controllers;

use App\Contracts\ScholarshipLogoServiceInterface;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves scholarship card images and organiser logos through the app itself, with a relative same-origin URL.
 * They used to be linked straight to /storage on APP_URL, which broke whenever `storage:link` was missing (or the
 * document root is not the app's public folder) or APP_URL did not match the real host; Try Out media had the same
 * problem (TryoutMediaController). Only the two scholarship folders on the public disk are served. File names are
 * unique per upload/fetch, so the browser may keep a copy for long.
 */
class ScholarshipMediaController extends Controller
{
    /**
     * Paths the route serves: one file directly in the card image or logo folder.
     */
    public const SERVED_PATH = '#^scholarship(s|-logos)/[A-Za-z0-9._-]+\.(png|jpe?g|webp)$#i';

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
     * Return the image file.
     *
     * @param  string  $path  Path on the public disk, e.g. scholarship-logos/12-abcdefghij.png.
     * @return Response The file response.
     */
    public function __invoke(string $path): Response
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        abort_if(str_contains($path, '..') || preg_match(self::SERVED_PATH, $path) !== 1 || ! isset(self::TYPES[$extension]), 404);

        $disk = Storage::disk(ScholarshipLogoServiceInterface::DISK);

        abort_unless($disk->exists($path), 404);

        $headers = ['Content-Type' => self::TYPES[$extension], 'Cache-Control' => 'private, max-age=2592000, immutable', 'X-Content-Type-Options' => 'nosniff'];

        if (config('filesystems.disks.'.ScholarshipLogoServiceInterface::DISK.'.driver') === 'local') {
            return new BinaryFileResponse($disk->path($path), 200, $headers, false, null, true, true);
        }

        return $disk->response($path, basename($path), $headers);
    }

    /**
     * Relative URL of a scholarship image or logo.
     *
     * @param  string|null  $path  Path on the public disk.
     * @return string|null The URL, or null without a path.
     */
    public static function urlFor(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        // A path this route does not serve (older uploads under another name) keeps its plain /storage address.
        if (preg_match(self::SERVED_PATH, $path) !== 1) {
            return Storage::disk(ScholarshipLogoServiceInterface::DISK)->url($path);
        }

        return route('scholarships.media', ['path' => $path], absolute: false);
    }
}

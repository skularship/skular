<?php

namespace App\Http\Controllers;

use App\Models\TryoutUnit;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves Try Out media (Listening audio, maps, Writing Task 1 charts) to logged-in mentees through the app itself,
 * with a relative same-origin URL. The media used to be linked straight to /storage on APP_URL, which stayed silent
 * or broken whenever `storage:link` was missing or APP_URL did not match the real host (http vs https). The file is
 * read from the media disk, falling back to the set media in database/data/tryout/media (same file name) when the
 * copy is missing. Range requests work, so the browser can buffer audio and show its duration. Only paths under
 * tryout/ are served; the media is not secret (keys and transcripts never live here).
 */
class TryoutMediaController extends Controller
{
    /**
     * Folder of the Try Out set media in the repository.
     */
    private const SET_MEDIA_DIR = 'database/data/tryout/media';

    /**
     * Content types per extension.
     *
     * @var array<string, string>
     */
    private const TYPES = [
        'mp3' => 'audio/mpeg',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
    ];

    /**
     * Return the media file.
     *
     * @param  string  $path  Path on the media disk, e.g. tryout/sets/ielts1-listening-1.mp3.
     * @return Response The file response.
     */
    public function __invoke(string $path): Response
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        abort_if(str_contains($path, '..') || ! str_starts_with($path, 'tryout/') || ! isset(self::TYPES[$extension]), 404);

        $headers = ['Content-Type' => self::TYPES[$extension], 'Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff'];
        $disk = Storage::disk(TryoutUnit::MEDIA_DISK);

        if ($disk->exists($path)) {
            if (config('filesystems.disks.'.TryoutUnit::MEDIA_DISK.'.driver') === 'local') {
                return new BinaryFileResponse($disk->path($path), 200, $headers, false, null, true, true);
            }

            return $disk->response($path, basename($path), $headers);
        }

        $fallback = base_path(self::SET_MEDIA_DIR.'/'.basename($path));

        abort_unless(is_file($fallback), 404);

        return new BinaryFileResponse($fallback, 200, $headers, false, null, true, true);
    }

    /**
     * Relative URL of a media file, versioned by its path so a replaced file is not served from the browser cache.
     *
     * @param  string|null  $path  Path on the media disk.
     * @return string|null The URL, or null without a path.
     */
    public static function urlFor(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        return route('tryout.media', ['path' => $path], absolute: false);
    }
}

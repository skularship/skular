<?php

namespace App\Contracts;

use App\Models\Scholarship;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Scholarship logos (keputusan Farhan 2026-12-05): picked automatically from the official page (scholarships.link) and
 * stored as our own small copy, never hotlinked. A logo the team uploaded (logo_source = admin) is never replaced
 * automatically; only the admin action "Ambil logo dari situs" may do that on purpose.
 */
interface ScholarshipLogoServiceInterface
{
    /**
     * Disk that serves logos to mentees.
     */
    public const DISK = 'public';

    /**
     * Directory on the disk that holds logos.
     */
    public const DIRECTORY = 'scholarship-logos';

    /**
     * Largest logo file accepted, in kilobytes (uploads and downloads).
     */
    public const MAX_KB = 1024;

    /**
     * logo_source of a logo picked from the official page.
     */
    public const SOURCE_AI = 'ai';

    /**
     * logo_source of a logo the team uploaded in Filament.
     */
    public const SOURCE_ADMIN = 'admin';

    /**
     * Read the official page and store its logo.
     *
     * @param  Scholarship  $scholarship  The scholarship to update.
     * @param  bool  $replace_admin  Also replace a logo the team uploaded (admin action only).
     * @return bool Whether a logo was stored.
     */
    public function fetch(Scholarship $scholarship, bool $replace_admin = false): bool;

    /**
     * Keep looking for a missing logo while mentees open the scholarship (revisi 2026-12-06): at most one try per
     * scholarship every few hours, the official page first and then its site's home page. Never touches a scholarship
     * that already has a logo. Never throws.
     *
     * @param  Scholarship  $scholarship  The scholarship to update.
     * @return bool Whether a logo was stored now.
     */
    public function ensure(Scholarship $scholarship): bool;

    /**
     * Store the logo found in HTML that was already downloaded, only when the scholarship has no logo yet.
     *
     * @param  Scholarship  $scholarship  The scholarship to update.
     * @param  string  $html  Raw HTML of the official page ('' = nothing to do).
     * @param  string  $base  Page address, to resolve relative links.
     * @return bool Whether a logo was stored.
     */
    public function captureFromHtml(Scholarship $scholarship, string $html, string $base): bool;

    /**
     * Store a logo uploaded by the team, re-encoded as a small PNG (the original file is never kept).
     *
     * @param  UploadedFile  $file  PNG, JPEG or WebP upload.
     * @return string Path relative to the disk root.
     *
     * @throws RuntimeException When the file cannot be read as an image.
     */
    public function storeUpload(UploadedFile $file): string;

    /**
     * Logo candidates in a page, best first: apple-touch-icon, an image named or marked "logo", og:image, then icons.
     *
     * @return array<int, string> Absolute http(s) URLs.
     */
    public function candidates(string $html, string $base): array;
}

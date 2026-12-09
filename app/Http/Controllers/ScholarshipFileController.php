<?php

namespace App\Http\Controllers;

use App\Contracts\ScholarshipBookletServiceInterface;
use App\Models\Scholarship;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves a scholarship booklet or official PDF from Skular's own copy (permintaan Farhan 2026-12-09: "tampilkan
 * booklet-nya di dalam website tanpa user pindah halaman"), so the detail page can show it in its in-page viewer. The
 * first request downloads the official file once (public addresses only, PDF only); later ones read the copy.
 */
class ScholarshipFileController extends Controller
{
    /**
     * Send the PDF inline, or 404 when the key is unknown or the file cannot be fetched.
     */
    public function __invoke(Scholarship $scholarship, string $key, ScholarshipBookletServiceInterface $booklets): BinaryFileResponse
    {
        $path = $booklets->viewablePath($scholarship, $key);
        abort_if($path === null, 404);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="booklet-'.$scholarship->id.'-'.$key.'.pdf"',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Contracts\StepAnalyticsServiceInterface;
use App\Models\Scholarship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Situs resmi" button (P1 2026-12-08, objektif 3): records one official_link step event, then sends the mentee to the
 * scholarship's own site. Only http/https links are followed; the step is "kirim" for a chosen scholarship, else "info".
 */
class OfficialLinkController extends Controller
{
    /**
     * Record the click and redirect to the official site, or 404 when the scholarship has no usable link.
     */
    public function __invoke(Request $request, Scholarship $scholarship, StepAnalyticsServiceInterface $analytics): RedirectResponse
    {
        $link = (string) $scholarship->link;
        $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
        abort_unless(in_array($scheme, ['http', 'https'], true), 404);

        $user = $request->user();

        if ($user !== null) {
            $application_id = $user->scholarshipApplications()->where('scholarship_id', $scholarship->id)->value('id');
            $analytics->record($user, $application_id === null ? null : (int) $application_id, $application_id === null ? 'info' : 'kirim', 'official_link');
        }

        return redirect()->away($link);
    }
}

<?php

namespace App\Http\Controllers;

use App\Contracts\BehaviorTrackerInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receives the visible time of a page view from resources/js/behavior.js (navigator.sendBeacon, revisi 2026-12-05).
 * Only rows of the caller's own visit are updated.
 */
class BehaviorDurationController extends Controller
{
    /**
     * Store the visible seconds of one page view.
     *
     * @param  Request  $request  Beacon with token and seconds.
     * @param  BehaviorTrackerInterface  $tracker  The tracker.
     * @return Response Always 204.
     */
    public function __invoke(Request $request, BehaviorTrackerInterface $tracker): Response
    {
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'seconds' => ['required', 'integer', 'min:0', 'max:86400'],
        ]);

        $visit = $request->session()->get('behavior.visit');
        $tracker->recordDuration((string) $data['token'], (int) $data['seconds'], is_string($visit) ? $visit : null);

        return response()->noContent();
    }
}

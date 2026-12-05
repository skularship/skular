<?php

namespace App\Http\Middleware;

use App\Contracts\BehaviorTrackerInterface;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records each successful HTML page view (also wire:navigate) for behaviour analytics (revisi 2026-12-05).
 * The token is set before rendering so partials/behavior can hand it to the browser for the visible time.
 */
class TrackPageView
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tracker = app(BehaviorTrackerInterface::class);

        if (! $tracker->shouldTrack($request)) {
            return $next($request);
        }

        $token = (string) Str::uuid();
        $request->attributes->set('skular_view', $token);

        $response = $next($request);

        if ($response->getStatusCode() === 200 && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $tracker->recordView($request, $token);
        }

        return $response;
    }
}

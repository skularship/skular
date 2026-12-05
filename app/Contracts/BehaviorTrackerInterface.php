<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Records first-party page views for behaviour analytics (revisi 2026-12-05): traffic source of the visit, the
 * previous page (flows), visible time per page and the first-touch source of each new account. No IP, no
 * third-party tools, no extra cookie.
 */
interface BehaviorTrackerInterface
{
    /**
     * Whether this request is a page view worth recording (GET page, not admin/assets/bots).
     *
     * @param  Request  $request  The incoming request.
     */
    public function shouldTrack(Request $request): bool;

    /**
     * Record one page view. Never throws: tracking must not break the page.
     *
     * @param  Request  $request  The page request (session started).
     * @param  string  $token  Random id the page sends back with its visible time.
     */
    public function recordView(Request $request, string $token): void;

    /**
     * Store the visible time of a page view of the current visit; keeps the largest value, capped.
     *
     * @param  string  $token  The page view token.
     * @param  int  $seconds  Visible seconds so far.
     * @param  string|null  $visit_key  The current visit id from the session; other visits' rows are ignored.
     */
    public function recordDuration(string $token, int $seconds, ?string $visit_key): void;

    /**
     * Give a user without one the first-touch source of the current visit.
     *
     * @param  User  $user  The signed-in user.
     * @param  Request  $request  The current request (session started).
     */
    public function attribute(User $user, Request $request): void;
}

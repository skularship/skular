<?php

namespace App\Contracts;

use App\Data\LiveMentorContextData;
use App\Models\User;

/**
 * Builds what Live Mentor AI knows about the page the mentee is on and, when needed, the mentee's profile summary
 * (revisi 2026-12-05). Every record is read for the signed-in mentee only; answer keys go in only where the mentee
 * already may see them (Pro review / Pelajari soal).
 */
interface LiveMentorContextServiceInterface
{
    /**
     * Resolve the page context.
     *
     * @param  User  $user  The mentee.
     * @param  string  $route  Route name captured when the page opened.
     * @param  array<string, int|string>  $params  Route parameters as keys (models already turned into ids).
     * @param  string|null  $focus  What the mentee is looking at, from the page ("tryout:R-12"); untrusted.
     * @param  string  $title  Browser title of the page; untrusted, only a label.
     * @return LiveMentorContextData The context.
     */
    public function resolve(User $user, string $route, array $params, ?string $focus = null, string $title = ''): LiveMentorContextData;

    /**
     * Short profile summary for the mentor: level, targets, eligibility facts, chosen scholarships, progress, plan.
     * Never name, email, phone or the mentee's written stories.
     *
     * @param  User  $user  The mentee.
     * @return string Plain text lines.
     */
    public function profileSummary(User $user): string;
}

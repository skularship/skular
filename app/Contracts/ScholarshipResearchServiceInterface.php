<?php

namespace App\Contracts;

use App\Models\Scholarship;
use App\Models\User;

/**
 * AI research of a scholarship (revisi 2026-12-06): reads the official page and builds the berkas checklist, the
 * sources and the official files. The result is saved on the scholarship, so every mentee benefits from it (network
 * effect): any mentee may refresh it once a week per scholarship, and a mentee who reported wrong info may refresh
 * once more so the AI reads the report.
 */
interface ScholarshipResearchServiceInterface
{
    /**
     * research_status of a checklist written by the team in Filament: shown as is, never replaced by the AI.
     */
    public const STATUS_ADMIN = 'admin';

    /**
     * research_status when the AI found no document it could trace to an accountable source: mentees see
     * "Coming soon" until the team writes the checklist.
     */
    public const STATUS_UNVERIFIED = 'unverified';

    /**
     * Whether the scholarship has no research yet (or a failed/stalled one that may run again).
     */
    public function needsResearch(Scholarship $scholarship): bool;

    /**
     * Whether a research run is going on right now (shown as the studying animation).
     */
    public function isRunning(Scholarship $scholarship): bool;

    /**
     * Run the research once (cache lock per scholarship) and save it. Pending reports are given to the AI as data
     * and marked as read. It ignores a closed tab (ignore_user_abort), so the result is saved for everyone even when
     * the mentee leaves the page.
     *
     * The deep run (riset massal, keputusan Farhan 2026-12-08: "cukup 1 kali riset tapi maksimal") reads more pages
     * and the official booklet PDF with a longer budget, and marks the scholarship deep_researched_at so the nightly
     * job never studies it again.
     *
     * @param  bool  $force  Run even when a result exists (refresh).
     * @param  bool  $deep  The one-time maximal run (console only: no 60 s web request limit).
     * @return bool True when the scholarship has a berkas checklist afterwards.
     */
    public function research(Scholarship $scholarship, bool $force = false, bool $deep = false): bool;

    /**
     * Whether this mentee may refresh the scholarship now: the weekly window has passed, or they have a report the
     * AI has not read yet.
     */
    public function canRefresh(Scholarship $scholarship, User $user): bool;

    /**
     * When the next weekly refresh opens, or null when it is open now.
     */
    public function nextRefreshAt(Scholarship $scholarship): ?\DateTimeInterface;
}

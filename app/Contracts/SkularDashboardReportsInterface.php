<?php

namespace App\Contracts;

use Carbon\CarbonImmutable;

/**
 * Builds the aggregated reports the /admin CEO dashboard reads (revisi 2026-12-06; the dashboard.skularship.com sync
 * was retired 2026-12-08):
 * behavior_day (DAU, pages, flows, paths, sources per WIB day), retention (weekly sign-up cohorts) and issues
 * (mentee complaints to fix and needs to build from). Everything is aggregated or redacted: no name, email, phone,
 * user id or ticket screenshot ever leaves Skular.
 */
interface SkularDashboardReportsInterface
{
    /**
     * One behavior_day report per WIB date from $from to $to (inclusive).
     *
     * @param  CarbonImmutable  $from  First date (any time on that day).
     * @param  CarbonImmutable  $to  Last date (any time on that day).
     * @return list<array<string, mixed>>
     */
    public function behaviorDays(CarbonImmutable $from, CarbonImmutable $to): array;

    /**
     * Weekly sign-up cohorts with the share of each cohort that opened Skular in week 0, 1, 2, ... after sign-up.
     *
     * @param  int  $weeks  Number of cohorts (max 12).
     * @return array{type: string, cohorts: list<array{week: string, size: int, weeks: list<int|null>}>}
     */
    public function retention(int $weeks = 12): array;

    /**
     * The current list of complaints (keluhan) and needs (kebutuhan), newest data, at most 500 items.
     *
     * @return array{type: string, items: list<array<string, mixed>>}
     */
    public function issues(): array;

    /**
     * Mentees who paid at least once, and mentees who opened Skular in the last 7 days.
     *
     * @return array{buyers: int, wau: int}
     */
    public function totals(): array;
}

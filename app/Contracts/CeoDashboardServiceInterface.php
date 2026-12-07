<?php

namespace App\Contracts;

/**
 * Numbers for the CEO dashboard in /admin (revisi 2026-12-06, malam): the daily chart (sign-ups, daily active
 * mentees, purchases, website visits), the drill-down of one day, mentee behaviour for a window (visits, pages, flows,
 * sources, active hours, weekly retention) and the complaint/need list without technical items. Counts and labels
 * only, never mentee identity. Technical items (AI failures, sync) belong to the Teknis page.
 */
interface CeoDashboardServiceInterface
{
    /**
     * One row per WIB date from $from to $to (inclusive).
     *
     * @param  bool  $with_money  Include purchases (null otherwise).
     * @param  string|null  $from  First WIB date (Y-m-d); null = 29 days before $to.
     * @param  string|null  $to  Last WIB date (Y-m-d); null = today.
     * @return list<array{date: string, signups: int, dau: int, purchases: int|null, visits: int}>
     */
    public function daily(bool $with_money, ?string $from = null, ?string $to = null): array;

    /**
     * Behaviour of one WIB date (the chart drill-down): top pages, sources, and visits per hour.
     *
     * @param  string  $date  WIB date (Y-m-d).
     * @return array{date: string, pages: list<array{page: string, label: string, views: int, avg_seconds: int|null, exit_pct: int}>, sources: list<array{source: string, visits: int}>, hours: list<int>}
     */
    public function day(string $date): array;

    /**
     * Behaviour over the last $days WIB days up to today.
     *
     * @param  int  $days  7, 30 or 90 (anything else = 30).
     * @return array{days: int, visits: int, pageviews: int, dau_avg: int, pages_per_visit: float, mobile_pct: int, minutes_per_visit: float, hours: list<int>, weekdays: list<list<int>>, pages: list<array{page: string, label: string, views: int, visits: int, avg_seconds: int|null, exit_pct: int, entries: int}>, flows: list<array{from: string, to: string, count: int}>, exits: list<array{page: string, count: int}>, sources: list<array{source: string, visits: int}>, retention: list<array{week: string, size: int, weeks: list<int|null>}>}
     */
    public function behavior(int $days): array;

    /**
     * Complaints (keluhan) and needs (kebutuhan) the CEO acts on, highest severity and count first. Technical items
     * (source "Sistem") are left out: they are on the Teknis page.
     *
     * @return array{keluhan: list<array<string, mixed>>, kebutuhan: list<array<string, mixed>>}
     */
    public function issues(): array;

    /**
     * Scholarship interest (revisi 2026-12-07): per scholarship, detail page views and unique visits in the last
     * $days WIB days (0 = all stored views), mentees who have it ticked now and ticks added in the window. Admins
     * left out. Most ticked first.
     *
     * @param  int  $days  7, 30, 90 or 0 (all).
     * @return list<array{id: int, name: string, level: string, views: int, visitors: int, checked: int, checked_new: int, conversion_pct: int|null}>
     */
    public function scholarshipInterest(int $days): array;

    /**
     * Technical items for the Teknis page (source "Sistem", e.g. AI failures).
     *
     * @return list<array<string, mixed>>
     */
    public function technicalIssues(): array;
}

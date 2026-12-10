<?php

namespace App\Contracts;

/**
 * Builds the insight-first top of the admin dashboard (revisi 2026-12-06): totals as of a date (mentees, buyers,
 * weekly active), the numbers that move Skular (sign-ups, active mentees, buyers, revenue) for a picked WIB date range
 * against the same-length range before with a trend inside it, the current mentee path (profiling, Beasiswa, Daftar
 * steps, payment) of mentees who signed up in the range with its biggest drop, and one sentence that sums it up.
 * Counts only; no mentee text. Results are cached briefly.
 */
interface DashboardInsightsServiceInterface
{
    /**
     * Headline numbers for a WIB date range, the same-length range before it, and a trend inside the range.
     *
     * @param  bool  $with_money  Include buyers and revenue (only for admins who may read orders while Toko is on).
     * @param  string|null  $from  First WIB date (Y-m-d); null = 6 days before $to.
     * @param  string|null  $to  Last WIB date (Y-m-d); null = today.
     * @return list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}>
     */
    public function kpis(bool $with_money, ?string $from = null, ?string $to = null): array;

    /**
     * Totals as of the end of a WIB date: all mentees, mentees who ever paid, and mentees active in the 7 days up to it.
     *
     * @param  bool  $with_money  Include buyers (null otherwise).
     * @param  string|null  $at  WIB date (Y-m-d); null = today.
     * @return array{users: int, buyers: int|null, wau: int}
     */
    public function totals(bool $with_money, ?string $at = null): array;

    /**
     * Clamp a picked WIB range: valid Y-m-d dates, not after today, not before the earliest date, at most a year
     * long, start before end. Missing values give the last 7 days.
     *
     * @param  string|null  $from  First date (Y-m-d).
     * @param  string|null  $to  Last date (Y-m-d).
     * @return array{0: string, 1: string} The clamped first and last date.
     */
    public function range(?string $from, ?string $to): array;

    /**
     * The current mentee path for mentees who signed up in a WIB date range.
     *
     * @param  bool  $with_money  Add the "Bayar" step.
     * @param  string|null  $from  First WIB date (Y-m-d); null = 29 days before $to.
     * @param  string|null  $to  Last WIB date (Y-m-d); null = today.
     * @return array{steps: list<array{key: string, label: string, hint: string, count: int, of_previous: int|null, of_first: int|null}>, bottleneck: string|null}
     */
    public function path(bool $with_money, ?string $from = null, ?string $to = null): array;

    /**
     * One plain sentence that sums up the range, built from kpis() and path().
     *
     * @param  list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}>  $kpis
     * @param  array{steps: list<array{key: string, label: string, hint: string, count: int, of_previous: int|null, of_first: int|null}>, bottleneck: string|null}  $path
     * @param  string  $period  How the range is named in the sentence ("minggu ini", "di rentang ini").
     * @return string The headline.
     */
    public function headline(array $kpis, array $path, string $period = 'minggu ini'): string;

    /**
     * Two full sentences that sum up the range (revisi 2026-12-10, Farhan: "insight + kesimpulan"): what happened,
     * then where to act first. Each sentence is a list of segments; flagged segments are the notable findings the
     * dashboard marks with a small red dot.
     *
     * @param  list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}>  $kpis
     * @param  array{steps: list<array{key: string, label: string, hint: string, count: int, of_previous: int|null, of_first: int|null}>, bottleneck: string|null}  $path
     * @param  string  $period  How the range is named ("minggu ini", "di rentang ini").
     * @return list<list<array{text: string, flag: bool}>>
     */
    public function summary(array $kpis, array $path, string $period = 'minggu ini'): array;
}

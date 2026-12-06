<?php

namespace App\Contracts;

/**
 * Builds the insight-first top of the admin dashboard (revisi 2026-12-06): the numbers that move Skular now
 * (sign-ups, active mentees, buyers, revenue) for the last 7 days against the 7 days before with an 8-week trend,
 * the current mentee path (profiling, Beasiswa, Daftar steps, payment) for recent sign-ups with its biggest drop,
 * and one sentence that sums it up. Counts only; no mentee text. Results are cached briefly.
 */
interface DashboardInsightsServiceInterface
{
    /**
     * Headline numbers with their previous window and weekly trend.
     *
     * @param  bool  $with_money  Include buyers and revenue (only for admins who may read orders while Toko is on).
     * @return list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}>
     */
    public function kpis(bool $with_money): array;

    /**
     * The current mentee path for mentees who signed up in the last $days days.
     *
     * @param  int  $days  Sign-up window.
     * @param  bool  $with_money  Add the "Bayar" step.
     * @return array{steps: list<array{key: string, label: string, hint: string, count: int, of_previous: int|null, of_first: int|null}>, bottleneck: string|null}
     */
    public function path(int $days, bool $with_money): array;

    /**
     * One plain sentence that sums up the week, built from kpis() and path().
     *
     * @param  list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}>  $kpis
     * @param  array{steps: list<array{key: string, label: string, hint: string, count: int, of_previous: int|null, of_first: int|null}>, bottleneck: string|null}  $path
     * @return string The headline.
     */
    public function headline(array $kpis, array $path): string;
}

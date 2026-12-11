<?php

namespace App\Contracts;

/**
 * Builds the Kalender Beasiswa: which scholarships open or close in each month of a year, plus the ones that usually
 * open in a month when this year's dates are not announced yet.
 */
interface ScholarshipCalendarServiceInterface
{
    /**
     * Twelve months of the given year, each with its scholarships.
     *
     * @param  int  $year  Calendar year.
     * @return list<array{month: int, label: string, items: list<array{id: int, name: string, level: string, kind: string, day: int|null, is_mine: bool}>}>
     */
    public function months(int $year, ?int $user_id = null): array;

    /**
     * One month as a real calendar (keputusan Farhan 2026-12-08: layout like a wall calendar): weeks Monday-Sunday
     * with the scholarships that open or close on each day, the ones that usually open this month (estimate), and an
     * agenda of the days that have something (for phones).
     *
     * @param  int  $year  Calendar year.
     * @param  int  $month  Month 1-12.
     * @param  int|null  $user_id  The mentee, to mark their own scholarships.
     * @param  array{search?: string, level?: string, scope?: string, funding?: string, location?: string, country?: string, province?: string, special?: string, semester?: int|null, lacking?: list<string>, mine?: bool}  $filters  Revisi 2026-12-10: the same filters as the Beasiswa list.
     * @return array{label: string, weeks: list<list<array{date: string, day: int, in_month: bool, is_today: bool, items: list<array{id: int, name: string, level: string, kind: string, day: int|null, is_mine: bool}>}>>, usual: list<array{id: int, name: string, level: string, kind: string, day: int|null, is_mine: bool}>, agenda: list<array{date: string, label: string, is_today: bool, items: list<array{id: int, name: string, level: string, kind: string, day: int|null, is_mine: bool}>}>, open_now: int}
     */
    public function month(int $year, int $month, ?int $user_id = null, array $filters = []): array;
}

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
}

<?php

namespace App\Services;

use App\Contracts\ScholarshipCalendarServiceInterface;
use App\Enums\ScholarshipStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use Carbon\CarbonImmutable;

/**
 * Kalender Beasiswa (masukan mentee 2026-12-06). A scholarship lands in a month as "open" (opening_date in that
 * year), "close" (closing_date in that year) or "usual" (no date this year: the month of its last known opening
 * date, or the team's usual_open_month). "usual" is always shown as an estimate.
 */
class ScholarshipCalendarService implements ScholarshipCalendarServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function months(int $year, ?int $user_id = null): array
    {
        $months = [];

        foreach (range(1, 12) as $month) {
            $date = CarbonImmutable::create($year, $month, 1)?->locale('id');
            $months[$month] = [
                'month' => $month,
                'label' => $date instanceof CarbonImmutable ? $date->translatedFormat('F') : (string) $month,
                'items' => [],
            ];
        }

        $mine = $user_id === null ? [] : ScholarshipApplication::query()->where('user_id', $user_id)->pluck('scholarship_id')->all();

        $scholarships = Scholarship::query()
            ->whereIn('status', [ScholarshipStatus::Active, ScholarshipStatus::Closed])
            ->whereNull('duplicate_of_id')
            ->orderBy('scholarship_name')
            ->get(['id', 'scholarship_name', 'level', 'opening_date', 'closing_date', 'usual_open_month']);

        foreach ($scholarships as $scholarship) {
            $item = fn (string $kind, ?int $day): array => [
                'id' => $scholarship->id,
                'name' => $scholarship->scholarship_name,
                'level' => $scholarship->level->value,
                'kind' => $kind,
                'day' => $day,
                'is_mine' => in_array($scholarship->id, $mine, true),
            ];

            $dated = false;

            if ($scholarship->opening_date?->year === $year) {
                $months[$scholarship->opening_date->month]['items'][] = $item('open', $scholarship->opening_date->day);
                $dated = true;
            }

            if ($scholarship->closing_date?->year === $year) {
                $months[$scholarship->closing_date->month]['items'][] = $item('close', $scholarship->closing_date->day);
                $dated = true;
            }

            if ($dated) {
                continue;
            }

            $usual = $scholarship->usual_open_month ?? $scholarship->opening_date?->month;

            if ($usual !== null && $usual >= 1 && $usual <= 12) {
                $months[$usual]['items'][] = $item('usual', null);
            }
        }

        /** @var array<int, array{month: int, label: string, items: list<array{id: int, name: string, level: string, kind: string, day: int|null, is_mine: bool}>}> $months */
        foreach ($months as &$entry) {
            usort($entry['items'], fn (array $a, array $b): int => [$a['day'] ?? 99, $a['name']] <=> [$b['day'] ?? 99, $b['name']]);
        }

        return array_values($months);
    }

    /**
     * {@inheritDoc}
     */
    public function month(int $year, int $month, ?int $user_id = null): array
    {
        $first = CarbonImmutable::create($year, max(1, min(12, $month)), 1)?->locale('id') ?? CarbonImmutable::today()->startOfMonth();
        $last = $first->endOfMonth()->startOfDay();
        $today = CarbonImmutable::today();
        $mine = $user_id === null ? [] : ScholarshipApplication::query()->where('user_id', $user_id)->pluck('scholarship_id')->all();

        $scholarships = Scholarship::query()
            ->whereIn('status', [ScholarshipStatus::Active, ScholarshipStatus::Closed])
            ->whereNull('duplicate_of_id')
            ->orderBy('scholarship_name')
            ->get(['id', 'scholarship_name', 'level', 'opening_date', 'closing_date', 'usual_open_month']);

        /** @var array<string, list<array{id: int, name: string, level: string, kind: string, day: int|null, is_mine: bool}>> $by_day */
        $by_day = [];
        $usual = [];
        $open_now = 0;

        foreach ($scholarships as $scholarship) {
            $item = fn (string $kind, ?int $day): array => [
                'id' => $scholarship->id,
                'name' => $scholarship->scholarship_name,
                'level' => $scholarship->level->value,
                'kind' => $kind,
                'day' => $day,
                'is_mine' => in_array($scholarship->id, $mine, true),
            ];
            $open = $scholarship->opening_date;
            $close = $scholarship->closing_date;

            if ($open !== null && $open->year === $year && $open->month === $first->month) {
                $by_day[$open->toDateString()][] = $item('open', $open->day);
            }

            if ($close !== null && $close->year === $year && $close->month === $first->month) {
                $by_day[$close->toDateString()][] = $item('close', $close->day);
            }

            // Open during this month (started before or in it, closes in or after it).
            if (($open === null || $open->lessThanOrEqualTo($last)) && $close !== null && $close->greaterThanOrEqualTo($first) && ($open !== null || $close->greaterThanOrEqualTo($first))) {
                $open_now++;
            }

            $has_date_this_year = ($open?->year === $year) || ($close?->year === $year);
            $usual_month = $scholarship->usual_open_month ?? $open?->month;

            if (! $has_date_this_year && $usual_month === $first->month) {
                $usual[] = $item('usual', null);
            }
        }

        $weeks = [];
        $cursor = $first->startOfWeek(CarbonImmutable::MONDAY);
        $end = $last->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay();

        while ($cursor->lessThanOrEqualTo($end)) {
            $week = [];

            for ($i = 0; $i < 7; $i++) {
                $date = $cursor->toDateString();
                $in_month = $cursor->month === $first->month;
                $week[] = [
                    'date' => $date,
                    'day' => $cursor->day,
                    'in_month' => $in_month,
                    'is_today' => $cursor->isSameDay($today),
                    'items' => $in_month ? ($by_day[$date] ?? []) : [],
                ];
                $cursor = $cursor->addDay();
            }

            $weeks[] = $week;
        }

        ksort($by_day);
        $agenda = [];

        foreach ($by_day as $date => $items) {
            $day = CarbonImmutable::parse($date)->locale('id');
            $agenda[] = [
                'date' => $date,
                'label' => $day->translatedFormat('l, j F'),
                'is_today' => $day->isSameDay($today),
                'items' => $items,
            ];
        }

        return [
            'label' => $first->translatedFormat('F Y'),
            'weeks' => $weeks,
            'usual' => $usual,
            'agenda' => $agenda,
            'open_now' => $open_now,
        ];
    }
}

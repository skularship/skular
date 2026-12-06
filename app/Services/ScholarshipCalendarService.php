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
}

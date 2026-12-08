<?php

namespace App\Services;

use App\Contracts\CommunitySignalServiceInterface;
use App\Enums\ApplicationStatus;
use App\Models\ApplicationStageResult;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Anonymous community signals per scholarship (P5 2026-12-08, objektif 7). Counts come from chosen scholarships and the
 * stage results mentees reported (Catat Hasil); only counts reach the cache and the page, never ids or names, and each
 * number needs at least community.min_count mentees behind it (k-anonymity). The chosen-by counts are one grouped
 * query, the stage results a second one that only the scholarship page asks for.
 */
class CommunitySignalService implements CommunitySignalServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function forScholarship(Scholarship $scholarship, ?User $viewer = null, ?bool $viewer_chose = null, bool $with_stages = true): array
    {
        $min = $this->minimum();
        $base = $this->chosenCounts($scholarship);

        // The viewer is never counted in "others" numbers.
        $viewer_chose ??= $viewer !== null && $viewer->scholarshipApplications()->where('scholarship_id', $scholarship->id)->exists();
        $mine = $viewer !== null && $viewer_chose ? 1 : 0;
        $preparing = $base['preparing'] - $mine;

        $same_field = null;
        $field = $viewer?->study_field;

        if ($field !== null) {
            $count = (int) ($base['fields'][$field->value] ?? 0) - $mine;
            $same_field = $count >= $min ? ['count' => $count, 'label' => (string) $field->getLabel()] : null;
        }

        return [
            'preparing' => $preparing >= $min ? $preparing : null,
            'same_field' => $same_field,
            'submitted' => $base['submitted'] >= $min ? $base['submitted'] : null,
            'stages' => $with_stages ? array_values(array_filter($this->stageCounts($scholarship), fn (array $stage): bool => $stage['reported'] >= $min)) : [],
        ];
    }

    /**
     * The k-anonymity floor (never below 3).
     */
    private function minimum(): int
    {
        return max(3, (int) config('community.min_count', 5));
    }

    /**
     * Mentees who chose the scholarship, those who submitted, and per study field, in one grouped query (cached).
     *
     * @return array{preparing: int, submitted: int, fields: array<string, int>}
     */
    private function chosenCounts(Scholarship $scholarship): array
    {
        return Cache::remember("community:chosen:{$scholarship->id}", $this->ttl(), function () use ($scholarship): array {
            $submitted_statuses = [ApplicationStatus::Submitted->value, ApplicationStatus::ResultReported->value];
            $counts = ['preparing' => 0, 'submitted' => 0, 'fields' => []];

            $rows = ScholarshipApplication::query()
                ->where('scholarship_id', $scholarship->id)
                ->join('users', 'users.id', '=', 'scholarship_applications.user_id')
                ->selectRaw('users.study_field as field, scholarship_applications.status as status, COUNT(*) as total')
                ->groupBy('users.study_field', 'scholarship_applications.status')
                ->toBase()
                ->get();

            foreach ($rows as $row) {
                $total = (int) $row->total;
                $counts['preparing'] += $total;
                $counts['submitted'] += in_array((string) $row->status, $submitted_statuses, true) ? $total : 0;

                if ($row->field !== null) {
                    $counts['fields'][(string) $row->field] = ($counts['fields'][(string) $row->field] ?? 0) + $total;
                }
            }

            return $counts;
        });
    }

    /**
     * Reported stage results of the scholarship, the three most reported stages (cached).
     *
     * @return list<array{stage: string, reported: int, passed: int}>
     */
    private function stageCounts(Scholarship $scholarship): array
    {
        return Cache::remember("community:stages:{$scholarship->id}", $this->ttl(), fn (): array => array_values(ApplicationStageResult::query()
            ->whereIn('scholarship_application_id', ScholarshipApplication::query()->where('scholarship_id', $scholarship->id)->select('id'))
            ->selectRaw("stage, COUNT(*) as reported, SUM(CASE WHEN outcome = 'lolos' THEN 1 ELSE 0 END) as passed")
            ->groupBy('stage')
            ->orderByDesc('reported')
            ->limit(3)
            ->toBase()
            ->get()
            ->map(fn ($row): array => ['stage' => (string) $row->stage, 'reported' => (int) $row->reported, 'passed' => (int) $row->passed])
            ->all()));
    }

    /**
     * Cache lifetime of the counts.
     */
    private function ttl(): \DateTimeInterface
    {
        return now()->addMinutes(max(1, (int) config('community.cache_minutes', 60)));
    }
}

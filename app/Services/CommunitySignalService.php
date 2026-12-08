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
 * number needs at least community.min_count mentees behind it (k-anonymity).
 */
class CommunitySignalService implements CommunitySignalServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function forScholarship(Scholarship $scholarship, ?User $viewer = null): array
    {
        $min = max(3, (int) config('community.min_count', 5));
        $base = $this->counts($scholarship);

        // The viewer is never counted in "others" numbers.
        $viewer_has_it = $viewer !== null && $viewer->scholarshipApplications()->where('scholarship_id', $scholarship->id)->exists();
        $preparing = $base['preparing'] - ($viewer_has_it ? 1 : 0);

        $same_field = null;
        $field = $viewer?->study_field;

        if ($field !== null) {
            $count = (int) ($base['fields'][$field->value] ?? 0) - ($viewer_has_it ? 1 : 0);
            $same_field = $count >= $min ? ['count' => $count, 'label' => (string) $field->getLabel()] : null;
        }

        return [
            'preparing' => $preparing >= $min ? $preparing : null,
            'same_field' => $same_field,
            'submitted' => $base['submitted'] >= $min ? $base['submitted'] : null,
            'stages' => array_values(array_filter($base['stages'], fn (array $stage): bool => $stage['reported'] >= $min)),
        ];
    }

    /**
     * Raw counts of one scholarship, cached for config('community.cache_minutes').
     *
     * @return array{preparing: int, submitted: int, fields: array<string, int>, stages: list<array{stage: string, reported: int, passed: int}>}
     */
    private function counts(Scholarship $scholarship): array
    {
        $minutes = max(1, (int) config('community.cache_minutes', 60));

        return Cache::remember("community:scholarship:{$scholarship->id}", now()->addMinutes($minutes), function () use ($scholarship): array {
            $applications = ScholarshipApplication::query()->where('scholarship_id', $scholarship->id);

            $fields = (clone $applications)
                ->join('users', 'users.id', '=', 'scholarship_applications.user_id')
                ->whereNotNull('users.study_field')
                ->selectRaw('users.study_field as field, COUNT(*) as total')
                ->groupBy('users.study_field')
                ->toBase()
                ->pluck('total', 'field')
                ->map(fn ($total): int => (int) $total)
                ->all();

            $stages = array_values(ApplicationStageResult::query()
                ->whereIn('scholarship_application_id', (clone $applications)->select('id'))
                ->selectRaw("stage, COUNT(*) as reported, SUM(CASE WHEN outcome = 'lolos' THEN 1 ELSE 0 END) as passed")
                ->groupBy('stage')
                ->orderByDesc('reported')
                ->limit(3)
                ->toBase()
                ->get()
                ->map(fn ($row): array => ['stage' => (string) $row->stage, 'reported' => (int) $row->reported, 'passed' => (int) $row->passed])
                ->all());

            return [
                'preparing' => (clone $applications)->count(),
                'submitted' => (clone $applications)->whereIn('status', [ApplicationStatus::Submitted, ApplicationStatus::ResultReported])->count(),
                'fields' => array_map('intval', $fields),
                'stages' => $stages,
            ];
        });
    }
}

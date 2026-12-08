<?php

namespace App\Services;

use App\Contracts\TeamDashboardServiceInterface;
use App\Enums\ReportStatus;
use App\Models\LiveMentorMessage;
use App\Models\Scholarship;
use App\Models\ScholarshipInfoReport;
use App\Models\ScholarshipStep;
use Illuminate\Support\Facades\DB;

/**
 * Per-role dashboard numbers (P2 2026-12-08, objektif 6 "dashboard per role, sangat simpel"): AI failures for the
 * technical view and the QC queue for the content view. Reads only; every number is a plain count.
 */
class TeamDashboardService implements TeamDashboardServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function aiFailures(int $hours = 24): array
    {
        $since = now()->subHours(max(1, $hours));

        return [
            'live_mentor_failed' => LiveMentorMessage::query()->where('created_at', '>=', $since)->where('status', LiveMentorMessage::STATUS_FAILED)->count(),
            'live_mentor_total' => LiveMentorMessage::query()->where('created_at', '>=', $since)->count(),
            'tryout_failed' => (int) DB::table('tryout_answers')->where('updated_at', '>=', $since)->where('ai_status', 'failed')->count(),
            'research_failed' => Scholarship::query()->where('research_status', 'failed')->where('updated_at', '>=', $since)->count(),
            // A research run holds a lock for minutes at most; "processing" for an hour means it died midway.
            'research_processing_stuck' => Scholarship::query()->where('research_status', 'processing')->where('research_started_at', '<', now()->subHour())->count(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function qcQueue(int $limit = 5): array
    {
        $unverified_steps = ScholarshipStep::query()
            ->where('source', ScholarshipStep::SOURCE_AI)
            ->whereNull('verified_at')
            ->selectRaw('scholarship_id, COUNT(*) as total')
            ->groupBy('scholarship_id')
            ->pluck('total', 'scholarship_id');

        $unverified_documents = [];

        Scholarship::query()->whereNotNull('research_documents')->select(['id', 'research_documents'])
            ->each(function (Scholarship $scholarship) use (&$unverified_documents): void {
                $open = count(array_filter($scholarship->research_documents ?? [], fn (array $row): bool => ! ($row['verified'] ?? false)));

                if ($open > 0) {
                    $unverified_documents[$scholarship->id] = $open;
                }
            });

        $ids = array_unique([...$unverified_steps->keys()->map(fn ($id): int => (int) $id)->all(), ...array_keys($unverified_documents)]);

        $popular = $ids === [] ? [] : array_values(Scholarship::query()
            ->whereKey($ids)
            ->withCount('applications')
            ->orderByDesc('applications_count')
            ->orderBy('scholarship_name')
            ->limit(max(1, $limit))
            ->get(['id', 'scholarship_name'])
            ->map(fn (Scholarship $scholarship): array => [
                'id' => $scholarship->id,
                'name' => (string) $scholarship->scholarship_name,
                'chosen' => (int) $scholarship->getAttribute('applications_count'),
                'steps_unverified' => (int) ($unverified_steps[$scholarship->id] ?? 0),
                'documents_unverified' => (int) ($unverified_documents[$scholarship->id] ?? 0),
            ])
            ->all());

        return [
            'steps_unverified' => (int) $unverified_steps->sum(),
            'documents_unverified' => array_sum($unverified_documents),
            'reports_open' => ScholarshipInfoReport::query()->whereIn('status', [ReportStatus::New, ReportStatus::InReview])->count(),
            'popular' => $popular,
        ];
    }
}

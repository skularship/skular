<?php

namespace App\Console\Commands;

use App\Contracts\ScholarshipQualityServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\ScholarshipStatus;
use App\Models\Scholarship;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Fill the scholarship database without waiting for a mentee to open each detail page (data beasiswa 2026-12-08):
 * runs the AI research (berkas, stages in their real timeline, eligibility limits, schedule, each with its source).
 *
 * Riset massal (keputusan Farhan 2026-12-08: "jangan diriset terus beasiswa yang sama setiap malam, cukup 1 kali
 * riset tapi maksimal"): each scholarship gets ONE deep run (more pages + the official booklet PDF, see
 * ai.scholarship_research.deep) and is never picked again once deep_researched_at is set. A site that keeps failing
 * is tried at most deep.max_attempts nights. Open scholarships first; checklists written by the team (research_status
 * admin) are skipped. `--all` / `--id` study chosen scholarships again on purpose.
 */
class ResearchScholarships extends Command
{
    /**
     * @var string
     */
    protected $signature = 'scholarships:research
        {--limit= : Most scholarships researched in one run (default ai.scholarship_research.backfill_per_run)}
        {--all : Study again scholarships that already had their deep research}
        {--id=* : Only these scholarship ids}';

    /**
     * @var string
     */
    protected $description = 'Let the AI read the official pages of scholarships whose data is still incomplete';

    /**
     * Research the selected scholarships one by one and report how many succeeded.
     *
     * @return int SUCCESS, or FAILURE when the research is switched off.
     */
    public function handle(ScholarshipResearchServiceInterface $research): int
    {
        if (! (bool) config('ai.scholarship_research.enabled', true)) {
            $this->warn('Riset AI beasiswa sedang dimatikan (AI_SCHOLARSHIP_RESEARCH).');

            return self::FAILURE;
        }

        $limit = max(1, (int) ($this->option('limit') ?? config('ai.scholarship_research.backfill_per_run', 25)));
        $ids = array_values(array_filter(array_map('intval', (array) $this->option('id'))));

        $scholarships = $this->researchable()
            ->when($ids !== [], fn ($query) => $query->whereKey($ids))
            ->when($ids === [] && ! $this->option('all'), fn ($query) => $query->where(fn ($query) => $query
                ->where(fn ($query) => $query
                    ->whereNull('deep_researched_at')
                    ->where('deep_research_attempts', '<', max(1, (int) config('ai.scholarship_research.deep.max_attempts', 2))))
                // Keputusan Farhan 2026-12-08 malam: every scholarship gets one booklet search (official site, then the
                // internet), also the ones studied before the booklet search existed.
                ->orWhereNull('booklet_searched_at')))
            // An admin's low rating asks the AI to research it again first.
            ->orderByRaw('CASE WHEN quality_source = ? AND quality_rating < ? THEN 0 ELSE 1 END', [ScholarshipQualityServiceInterface::SOURCE_ADMIN, Scholarship::QUALITY_LOCK_MIN])
            ->orderByRaw('CASE status WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END', [ScholarshipStatus::Active->value, ScholarshipStatus::Draft->value])
            ->orderBy('deep_research_attempts')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $done = 0;

        foreach ($scholarships as $scholarship) {
            $ok = $research->research($scholarship, force: true, deep: true);
            $scholarship->refresh();

            if ($scholarship->eligibilityChecked() && $ok) {
                $done++;
            }

            $this->line(($ok ? 'OK    ' : 'GAGAL ').$scholarship->scholarship_name);
        }

        $left = $this->researchable()
            ->whereNull('deep_researched_at')
            ->where('deep_research_attempts', '<', max(1, (int) config('ai.scholarship_research.deep.max_attempts', 2)))
            ->count();

        $this->info("Selesai: {$done} dari {$scholarships->count()} beasiswa terisi. Belum diriset mendalam: {$left}. Lihat Admin > Kesehatan data beasiswa.");

        return self::SUCCESS;
    }

    /**
     * Scholarships the AI may research: listed, with an official link, not a team checklist, and not locked by an
     * admin data quality rating of 3 or more (rating kualitas data, revisi 2026-12-10).
     *
     * @return Builder<Scholarship>
     */
    private function researchable(): Builder
    {
        return Scholarship::query()
            ->whereIn('status', [ScholarshipStatus::Active, ScholarshipStatus::Closed, ScholarshipStatus::Draft])
            ->whereNotNull('link')
            ->where(fn ($query) => $query->whereNull('research_status')->orWhere('research_status', '!=', 'admin'))
            ->where(fn ($query) => $query
                ->whereNull('quality_source')
                ->orWhere('quality_source', '!=', ScholarshipQualityServiceInterface::SOURCE_ADMIN)
                ->orWhere('quality_rating', '<', Scholarship::QUALITY_LOCK_MIN));
    }
}

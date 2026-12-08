<?php

namespace App\Console\Commands;

use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\ScholarshipStatus;
use App\Models\Scholarship;
use Illuminate\Console\Command;

/**
 * Fill the scholarship database without waiting for a mentee to open each detail page (data beasiswa 2026-12-08):
 * runs the AI research (berkas, stages, eligibility limits, schedule) for scholarships whose limits were never
 * checked, open ones first. Checklists written by the team (research_status admin) are skipped. Runs daily with a
 * small limit (ai.scholarship_research.backfill_per_run) so the cost stays predictable; safe to run again.
 */
class ResearchScholarships extends Command
{
    /**
     * @var string
     */
    protected $signature = 'scholarships:research
        {--limit= : Most scholarships researched in one run (default ai.scholarship_research.backfill_per_run)}
        {--all : Also research scholarships whose limits were already checked by the AI}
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

        $scholarships = Scholarship::query()
            ->whereIn('status', [ScholarshipStatus::Active, ScholarshipStatus::Closed, ScholarshipStatus::Draft])
            ->whereNotNull('link')
            ->where(fn ($query) => $query->whereNull('research_status')->orWhere('research_status', '!=', 'admin'))
            ->when($ids !== [], fn ($query) => $query->whereKey($ids))
            ->when($ids === [] && ! $this->option('all'), fn ($query) => $query->whereNull('eligibility_checked_at'))
            ->orderByRaw('CASE status WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END', [ScholarshipStatus::Active->value, ScholarshipStatus::Draft->value])
            ->orderBy('eligibility_checked_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $done = 0;

        foreach ($scholarships as $scholarship) {
            $ok = $research->research($scholarship, force: true);
            $scholarship->refresh();

            if ($scholarship->eligibilityChecked() && $ok) {
                $done++;
            }

            $this->line(($ok ? 'OK    ' : 'GAGAL ').$scholarship->scholarship_name);
        }

        $left = Scholarship::query()
            ->whereIn('status', [ScholarshipStatus::Active, ScholarshipStatus::Closed, ScholarshipStatus::Draft])
            ->whereNull('eligibility_checked_at')
            ->count();

        $this->info("Selesai: {$done} dari {$scholarships->count()} beasiswa terisi. Belum dicek: {$left}. Lihat Admin > Kesehatan data beasiswa.");

        return self::SUCCESS;
    }
}

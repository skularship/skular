<?php

namespace App\Console\Commands;

use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\ScholarshipKnowledge;
use App\Models\Scholarship;
use App\Models\ScholarshipStep;
use App\Services\ContentCache;
use Illuminate\Console\Command;

/**
 * One-off cleanup after the research turned strict (keputusan Farhan 2026-12-08, misinfo berkas such as SKTM for BU):
 * removes what the old lenient research stored without an exact source quote (documents, stages, the text of stages,
 * the SKTM limit), never touching what the team wrote or verified, and queues every cleaned scholarship for one new deep
 * research night. Safe to run again.
 */
class StrictScholarshipCleanup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scholarships:strict-cleanup {--dry-run : Only count what would change}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove AI scholarship info without a source, then queue one strict deep research';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $cleaned = 0;

        Scholarship::query()->where('knowledge_status', ScholarshipKnowledge::Info)->each(function (Scholarship $scholarship) use ($dry, &$cleaned): void {
            $changed = false;
            $updates = [];

            if ($scholarship->research_status !== ScholarshipResearchServiceInterface::STATUS_ADMIN && is_array($scholarship->research_documents)) {
                $kept = array_values(array_filter($scholarship->research_documents, fn (array $document): bool => (bool) ($document['verified'] ?? false) || (filled($document['source_url'] ?? null) && filled($document['source_quote'] ?? null))));

                if (count($kept) !== count($scholarship->research_documents)) {
                    $updates['research_documents'] = $kept;
                    $updates['research_status'] = $kept === [] ? ScholarshipResearchServiceInterface::STATUS_UNVERIFIED : $scholarship->research_status;
                }
            }

            if ($scholarship->eligibility_source === 'ai') {
                $sources = $scholarship->research_field_sources ?? [];
                $sourced = fn (string $field): bool => filled($sources[$field]['url'] ?? null);

                if ($scholarship->sktm_require && ! $sourced('sktm_required')) {
                    $updates['sktm_require'] = false;
                }
            }

            $locked = $scholarship->steps()->where(fn ($query) => $query->where('source', '!=', ScholarshipStep::SOURCE_AI)->orWhereNotNull('verified_at'))->exists();
            $ai_steps = $locked ? collect() : $scholarship->steps()->where('source', ScholarshipStep::SOURCE_AI)->get();

            if ($ai_steps->isNotEmpty()) {
                $changed = true;

                if (! $dry) {
                    // The text of an old AI stage was never checked against its source: only the title stays.
                    // No exact quote (the old 75%-of-words match stored none): the stage may be made up, like TPA in BU.
                    $scholarship->steps()->where('source', ScholarshipStep::SOURCE_AI)->where(fn ($query) => $query->whereNull('source_url')->orWhereNull('source_quote'))->delete();
                    $scholarship->steps()->where('source', ScholarshipStep::SOURCE_AI)->update(['body' => null, 'example' => null]);
                }
            }

            if ($updates !== [] || $changed) {
                $cleaned++;

                if (! $dry) {
                    // One new strict deep research night (scholarships:research picks deep_researched_at = null).
                    $scholarship->forceFill([...$updates, 'deep_researched_at' => null, 'deep_research_attempts' => 0])->saveQuietly();
                }
            }
        });

        if (! $dry && $cleaned > 0) {
            ContentCache::bump();
        }

        $this->info(($dry ? 'Akan dibersihkan: ' : 'Dibersihkan: ').$cleaned.' beasiswa.');

        return self::SUCCESS;
    }
}

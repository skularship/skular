<?php

namespace App\Console\Commands;

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Contracts\ScholarshipQualityServiceInterface;
use Illuminate\Console\Command;

/**
 * Put the hand-checked scholarship data (`database/data/scholarships/curated.json`, revisi 2026-12-09) onto every
 * scholarship whose name and level match an entry (a hidden duplicate gets the same facts), as verified team data the
 * AI never replaces. Without --apply it only shows what would change. Each match also gets its automatic data quality
 * rating from the entry's confidence (rating kualitas data, revisi 2026-12-10); --rate-only writes just that. A
 * scholarship an admin rated is left as it is.
 */
class ApplyCuratedScholarships extends Command
{
    /**
     * @var string
     */
    protected $signature = 'scholarships:apply-curated
        {--only=* : Slugs to apply (default: all in the file)}
        {--apply : Write to the database (default: dry run)}
        {--force : Also replace a berkas checklist the team wrote in the admin}
        {--rate-only : Only write the automatic data quality rating (needs --apply)}';

    /**
     * @var string
     */
    protected $description = 'Pasang data beasiswa yang dicek manual tim Skular (berkas, tahapan, dana) dan kunci dari riset AI';

    /**
     * Match every entry, then show or write it. An entry matching no scholarship is only reported.
     */
    public function handle(CuratedScholarshipServiceInterface $curated, ScholarshipQualityServiceInterface $quality): int
    {
        $apply = (bool) $this->option('apply');
        $rate_only = (bool) $this->option('rate-only');
        $matched = 0;

        foreach ($curated->entries(array_values(array_filter((array) $this->option('only'), 'is_string'))) as $entry) {
            $slug = (string) ($entry['slug'] ?? '');
            $candidates = $curated->candidates($entry);

            if ($candidates->isEmpty()) {
                $this->warn($slug.': tidak ada beasiswa yang cocok (nama + jenjang), dilewati.');

                continue;
            }

            foreach ($candidates as $scholarship) {
                $matched++;
                $label = sprintf('%s -> #%d %s (%s)', $slug, $scholarship->id, $scholarship->scholarship_name, $scholarship->level->value);

                if (! $apply) {
                    $this->line('[dry run] '.$label.sprintf(' (%d berkas, %d tahapan)', count((array) ($entry['documents'] ?? [])), count((array) ($entry['stages'] ?? []))));

                    continue;
                }

                if ($scholarship->quality_source === ScholarshipQualityServiceInterface::SOURCE_ADMIN) {
                    $this->line($label.' (sudah dirating admin, tidak diubah)');

                    continue;
                }

                $confidence = is_string($entry['confidence'] ?? null) ? $entry['confidence'] : null;

                if ($rate_only) {
                    $quality->rateFromCuration($scholarship, $confidence);
                    $this->info($label.' (rating '.$scholarship->quality_rating.')');

                    continue;
                }

                $result = $curated->apply($scholarship, $entry, (bool) $this->option('force'));
                $quality->rateFromCuration($scholarship->refresh(), $confidence);
                $this->info($label
                    .($result['steps'] ? '' : ' (tahapan buatan tim sudah ada, tidak diganti)')
                    .($result['documents'] ? '' : ' (checklist buatan tim sudah ada, tidak diganti; pakai --force)'));
            }
        }

        $this->comment($apply ? $matched.' beasiswa diperbarui.' : 'Belum ada yang ditulis. Tambahkan --apply untuk memasang.');

        return self::SUCCESS;
    }
}

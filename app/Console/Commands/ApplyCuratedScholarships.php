<?php

namespace App\Console\Commands;

use App\Contracts\CuratedScholarshipServiceInterface;
use Illuminate\Console\Command;

/**
 * Put the hand-checked scholarship data (`database/data/scholarships/curated.json`, revisi 2026-12-09) onto every
 * scholarship whose name and level match an entry (a hidden duplicate gets the same facts), as verified team data the
 * AI never replaces. Without --apply it only shows what would change.
 */
class ApplyCuratedScholarships extends Command
{
    /**
     * @var string
     */
    protected $signature = 'scholarships:apply-curated
        {--only=* : Slugs to apply (default: all in the file)}
        {--apply : Write to the database (default: dry run)}
        {--force : Also replace a berkas checklist the team wrote in the admin}';

    /**
     * @var string
     */
    protected $description = 'Pasang data beasiswa yang dicek manual tim Skular (berkas, tahapan, dana) dan kunci dari riset AI';

    /**
     * Match every entry, then show or write it. An entry matching no scholarship is only reported.
     */
    public function handle(CuratedScholarshipServiceInterface $curated): int
    {
        $apply = (bool) $this->option('apply');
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

                $result = $curated->apply($scholarship, $entry, (bool) $this->option('force'));
                $this->info($label
                    .($result['steps'] ? '' : ' (tahapan buatan tim sudah ada, tidak diganti)')
                    .($result['documents'] ? '' : ' (checklist buatan tim sudah ada, tidak diganti; pakai --force)'));
            }
        }

        $this->comment($apply ? $matched.' beasiswa diperbarui.' : 'Belum ada yang ditulis. Tambahkan --apply untuk memasang.');

        return self::SUCCESS;
    }
}

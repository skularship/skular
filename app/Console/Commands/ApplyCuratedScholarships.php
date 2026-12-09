<?php

namespace App\Console\Commands;

use App\Contracts\CuratedScholarshipServiceInterface;
use Illuminate\Console\Command;

/**
 * Put the hand-checked scholarship data (`database/data/scholarships/curated.json`, revisi 2026-12-09) onto the
 * matching scholarships and lock it so only an admin changes it. Without --apply it only shows what would change.
 * A slug matching zero or several scholarships is skipped unless --id picks one.
 */
class ApplyCuratedScholarships extends Command
{
    /**
     * @var string
     */
    protected $signature = 'scholarships:apply-curated
        {--only=* : Slugs to apply (default: all in the file)}
        {--id=* : slug=ID to pick the scholarship when the name matches several}
        {--apply : Write to the database (default: dry run)}';

    /**
     * @var string
     */
    protected $description = 'Pasang data beasiswa yang dicek manual tim Skular dan kunci dari riset AI';

    /**
     * Match every entry, then show or write it.
     *
     * @return int FAILURE when an entry could not be matched to exactly one scholarship.
     */
    public function handle(CuratedScholarshipServiceInterface $curated): int
    {
        $picked = [];

        foreach ((array) $this->option('id') as $pair) {
            [$slug, $id] = array_pad(explode('=', (string) $pair, 2), 2, '');
            $picked[$slug] = (int) $id;
        }

        $apply = (bool) $this->option('apply');
        $failed = false;

        foreach ($curated->entries(array_values(array_filter((array) $this->option('only'), 'is_string'))) as $entry) {
            $slug = (string) ($entry['slug'] ?? '');
            $candidates = $curated->candidates($entry);

            if (isset($picked[$slug])) {
                $candidates = $candidates->where('id', $picked[$slug])->values();
            }

            if ($candidates->count() !== 1) {
                $failed = true;
                $this->warn(sprintf('%s: %d beasiswa cocok, dilewati. %s', $slug, $candidates->count(), $candidates->map(fn ($s): string => "#{$s->id} {$s->scholarship_name}")->implode('; ')));

                continue;
            }

            $scholarship = $candidates->first();
            $label = sprintf('%s -> #%d %s', $slug, $scholarship->id, $scholarship->scholarship_name);

            if (! $apply) {
                $this->line('[dry run] '.$label.sprintf(' (%d berkas, %d tahapan)', count((array) ($entry['documents'] ?? [])), count((array) ($entry['stages'] ?? []))));

                continue;
            }

            $result = $curated->apply($scholarship, $entry);
            $this->info($label.($result['steps'] ? '' : ' (tahapan buatan tim sudah ada, tidak diganti)'));
        }

        if (! $apply) {
            $this->comment('Belum ada yang ditulis. Tambahkan --apply untuk memasang.');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}

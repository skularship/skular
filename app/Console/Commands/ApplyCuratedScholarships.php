<?php

namespace App\Console\Commands;

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Contracts\ScholarshipQualityServiceInterface;
use App\Models\Scholarship;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Put the hand-checked scholarship data (`database/data/scholarships/curated.json`, revisi 2026-12-09) onto every
 * scholarship whose name and level match an entry (a hidden duplicate gets the same facts), as verified team data the
 * AI never replaces. Without --apply it only shows what would change. Each match also gets its automatic data quality
 * rating from the entry's confidence (rating kualitas data, revisi 2026-12-10); --rate-only writes just that. A
 * scholarship an admin rated is left as it is.
 *
 * Gelombang 2 (2026-12-10): with --create a programme that has no row yet is added, but only after the duplicate
 * guard (CuratedScholarshipServiceInterface::plan()) found neither the same programme under another name nor a
 * similar one; a similar row stops the creation and is reported, and --target links the entry to a row by hand.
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
        {--rate-only : Only write the automatic data quality rating (needs --apply)}
        {--create : Add a programme that has no row yet, after the duplicate guard}
        {--target= : Put the single --only entry on this scholarship id (resolves a "mirip" report)}';

    /**
     * @var string
     */
    protected $description = 'Pasang data beasiswa yang dicek manual tim Skular (berkas, tahapan, dana) dan kunci dari riset AI';

    /**
     * Match every entry, then show or write it. An entry matching no scholarship is only reported (or, with
     * --create, added when the duplicate guard finds nothing like it).
     */
    public function handle(CuratedScholarshipServiceInterface $curated, ScholarshipQualityServiceInterface $quality): int
    {
        $apply = (bool) $this->option('apply');
        $entries = $curated->entries(array_values(array_filter((array) $this->option('only'), 'is_string')));
        $target = $this->option('target');
        $matched = 0;
        $created = 0;

        if (is_string($target) && $target !== '') {
            $scholarship = Scholarship::query()->find((int) $target);

            if (count($entries) !== 1 || $scholarship === null) {
                $this->error('--target butuh tepat satu --only yang ada di file dan id beasiswa yang ada.');

                return self::FAILURE;
            }

            $this->write($curated, $quality, $scholarship, $entries[0], $apply, ' (dipasang manual)');

            return self::SUCCESS;
        }

        foreach ($entries as $entry) {
            $slug = (string) ($entry['slug'] ?? '');

            if ((bool) $this->option('create')) {
                foreach ($curated->plan($entry) as $step) {
                    $level = $step['level']->value;

                    if ($step['action'] === 'similar') {
                        $similar = $step['rows']->map(fn (Scholarship $row): string => sprintf('#%d "%s" (%s)', $row->id, $row->scholarship_name, $row->level->value))->implode(', ');
                        $message = sprintf('%s [%s]: mirip %s, tidak dibuat agar tidak dobel. Cek dulu nama dan jenjangnya, lalu pasang ke baris itu dengan --only=%s --target=ID, atau tulis nama program lain itu di "distinct".', $slug, $level, $similar, $slug);
                        $this->warn($message);

                        if ($apply) {
                            Log::warning('scholarships:apply-curated '.$message);
                        }

                        continue;
                    }

                    if ($step['action'] === 'create') {
                        if (! $apply) {
                            $this->line(sprintf('[dry run] %s [%s]: belum ada, baris baru akan dibuat.', $slug, $level));

                            continue;
                        }

                        $created++;
                        $this->write($curated, $quality, $curated->create($entry, $step['level']), $entry, true, ' (baru)');

                        continue;
                    }

                    foreach ($step['rows'] as $scholarship) {
                        $matched++;
                        $this->write($curated, $quality, $scholarship, $entry, $apply, in_array($scholarship->id, $step['equivalent'], true) ? ' (nama setara / halaman resmi sama)' : '');
                    }
                }

                continue;
            }

            $candidates = $curated->candidates($entry);

            if ($candidates->isEmpty()) {
                $this->warn($slug.': tidak ada beasiswa yang cocok (nama + jenjang), dilewati.');

                continue;
            }

            foreach ($candidates as $scholarship) {
                $matched++;
                $this->write($curated, $quality, $scholarship, $entry, $apply);
            }
        }

        $this->comment($apply
            ? sprintf('%d beasiswa diperbarui, %d baris baru.', $matched, $created)
            : 'Belum ada yang ditulis. Tambahkan --apply untuk memasang.');

        return self::SUCCESS;
    }

    /**
     * Show (dry run) or write one entry onto one scholarship, then rate it from the entry's confidence. A scholarship
     * an admin rated is left as it is.
     *
     * @param  array<string, mixed>  $entry
     */
    private function write(CuratedScholarshipServiceInterface $curated, ScholarshipQualityServiceInterface $quality, Scholarship $scholarship, array $entry, bool $apply, string $suffix = ''): void
    {
        $label = sprintf('%s -> #%d %s (%s)%s', (string) ($entry['slug'] ?? ''), $scholarship->id, $scholarship->scholarship_name, $scholarship->level->value, $suffix);

        if (! $apply) {
            $this->line('[dry run] '.$label.sprintf(' (%d berkas, %d tahapan)', count((array) ($entry['documents'] ?? [])), count((array) ($entry['stages'] ?? []))));

            return;
        }

        if ($scholarship->quality_source === ScholarshipQualityServiceInterface::SOURCE_ADMIN) {
            $this->line($label.' (sudah dirating admin, tidak diubah)');

            return;
        }

        $confidence = is_string($entry['confidence'] ?? null) ? $entry['confidence'] : null;

        if ((bool) $this->option('rate-only')) {
            $quality->rateFromCuration($scholarship, $confidence);
            $this->info($label.' (rating '.$scholarship->quality_rating.')');

            return;
        }

        $result = $curated->apply($scholarship, $entry, (bool) $this->option('force'));
        $quality->rateFromCuration($scholarship->refresh(), $confidence);
        $this->info($label
            .($result['steps'] ? '' : ' (tahapan buatan tim sudah ada, tidak diganti)')
            .($result['documents'] ? '' : ' (checklist buatan tim sudah ada, tidak diganti; pakai --force)'));
    }
}

<?php

namespace App\Console\Commands;

use App\Contracts\ScholarshipAudienceServiceInterface;
use Illuminate\Console\Command;

/**
 * Fill the empty audience columns (scope, destination countries, provinces, campuses) of scholarships outside
 * curated.json from database/data/scholarships/audience.json (revisi 2026-12-11). Without --apply it only shows what
 * would change.
 */
class ApplyScholarshipAudience extends Command
{
    /**
     * @var string
     */
    protected $signature = 'scholarships:apply-audience {--apply : Write to the database (default: dry run)}';

    /**
     * @var string
     */
    protected $description = 'Isi kolom negara tujuan, provinsi, kampus, dan lingkup beasiswa di luar data kurasi (hanya yang kosong)';

    /**
     * Show or write the audience columns.
     */
    public function handle(ScholarshipAudienceServiceInterface $audience): int
    {
        $apply = (bool) $this->option('apply');
        $result = $audience->apply($apply);

        foreach ($result['changed'] as $row) {
            $this->line(sprintf('%s #%d %s (%s): %s', $apply ? 'DIISI' : 'AKAN DIISI', $row['id'], $row['name'], $row['level'], implode(', ', $row['columns'])));
        }

        foreach ($result['missing'] as $name) {
            $this->warn('Tidak ketemu: '.$name);
        }

        $this->info(sprintf('%d baris %s, %d nama tidak ketemu.', count($result['changed']), $apply ? 'diisi' : 'akan diisi', count($result['missing'])));

        return self::SUCCESS;
    }
}

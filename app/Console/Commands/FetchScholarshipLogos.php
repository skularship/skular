<?php

namespace App\Console\Commands;

use App\Contracts\ScholarshipLogoServiceInterface;
use App\Models\Scholarship;
use Illuminate\Console\Command;

/**
 * Fill in missing scholarship logos from each official page (keputusan Farhan 2026-12-05). Only scholarships without a
 * logo and with a link are read, so team uploads and logos already checked are never touched. Safe to run again.
 */
class FetchScholarshipLogos extends Command
{
    /**
     * @var string
     */
    protected $signature = 'scholarships:fetch-logos {--limit=200 : Most scholarships read in one run}';

    /**
     * @var string
     */
    protected $description = 'Take the logo of every scholarship without one from its official site';

    /**
     * Read the official pages and report how many logos were stored.
     *
     * @return int Always SUCCESS: a page without a usable logo is just skipped.
     */
    public function handle(ScholarshipLogoServiceInterface $logos): int
    {
        $stored = 0;
        $read = 0;

        Scholarship::query()
            ->whereNull('logo_path')
            ->whereNotNull('link')
            ->orderBy('id')
            ->limit(max(1, (int) $this->option('limit')))
            ->get()
            ->each(function (Scholarship $scholarship) use ($logos, &$stored, &$read): void {
                $read++;

                if ($logos->fetch($scholarship)) {
                    $stored++;
                    $this->line('Logo tersimpan: '.$scholarship->scholarship_name);
                }
            });

        $this->info("Selesai: {$stored} logo dari {$read} beasiswa. Cek hasilnya di admin (Beasiswa > Logo beasiswa).");

        return self::SUCCESS;
    }
}

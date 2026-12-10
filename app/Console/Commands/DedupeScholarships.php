<?php

namespace App\Console\Commands;

use App\Contracts\ScholarshipDuplicateServiceInterface;
use App\Services\ContentCache;
use Illuminate\Console\Command;

/**
 * Marks scholarship rows that repeat another one (keputusan Farhan 2026-12-08: "ada beasiswa yang double"), so mentees
 * see each scholarship once. Nothing is deleted. Runs nightly after `scholarships:research`.
 */
class DedupeScholarships extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scholarships:dedupe {--force : Also mark rows the team marked "Bukan duplikat"}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hide scholarship rows that repeat another one (same jenjang, same name or official page)';

    /**
     * Execute the console command.
     */
    public function handle(ScholarshipDuplicateServiceInterface $duplicates): int
    {
        $result = $duplicates->markAll((bool) $this->option('force'));

        if ($result['marked'] > 0) {
            ContentCache::bump();
        }

        $this->info(sprintf('%d kelompok duplikat, %d baris baru ditandai.', $result['groups'], $result['marked']));

        return self::SUCCESS;
    }
}

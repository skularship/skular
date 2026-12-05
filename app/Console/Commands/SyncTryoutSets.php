<?php

namespace App\Console\Commands;

use App\Models\Tryout;
use Database\Seeders\TryoutSetSeeder;
use Illuminate\Console\Command;

/**
 * Load the full Try Out sets from database/data/tryout into the database (revisi 2026-12-07: run on every deploy, so
 * new or changed sets reach mentees without a manual seed). Idempotent: answered questions are kept, changed media
 * is copied again, and a set the admin turned back to draft stays a draft.
 */
class SyncTryoutSets extends Command
{
    /**
     * @var string
     */
    protected $signature = 'tryout:sync-sets';

    /**
     * @var string
     */
    protected $description = 'Load or refresh the full Try Out sets (IELTS, TOEFL, SAT, TOEFL ITP, TBS) from database/data/tryout';

    /**
     * Run the set seeder and report what mentees can see.
     *
     * @return int SUCCESS, or FAILURE when a set file is invalid.
     */
    public function handle(): int
    {
        try {
            $this->callSilent('db:seed', ['--class' => TryoutSetSeeder::class, '--force' => true]);
        } catch (\Throwable $exception) {
            $this->error('Gagal memuat set Try Out: '.$exception->getMessage());

            return self::FAILURE;
        }

        $published = Tryout::query()->published()->count();
        $this->info("Set Try Out tersinkron. {$published} Try Out terbit untuk mentee.");

        return self::SUCCESS;
    }
}

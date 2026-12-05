<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Data step (revisi 2026-12-07): load the full Try Out sets once on the next deploy, because they used to appear only
 * after a manual `db:seed --class=TryoutSetSeeder` and mentees saw an empty Try Out page. Later deploys run
 * `php artisan tryout:sync-sets`. Skipped in the test suite (tests seed what they need). Adds rows only; nothing is
 * changed or removed on rollback.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        Artisan::call('tryout:sync-sets');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Content and mentee attempts are kept (AGENTS rule 9).
    }
};

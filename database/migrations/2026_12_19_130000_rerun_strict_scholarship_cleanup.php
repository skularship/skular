<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Keputusan Farhan 2026-12-08 (TPA dan CV di BU, Esai di KIP-K): the strict cleanup now also removes AI documents and
 * stages that only had a loose word match (no exact quote). Runs it once more; nothing the team verified changes.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Artisan::call('scholarships:strict-cleanup');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The removed AI items come back only through a new strict research, so there is nothing to restore.
    }
};

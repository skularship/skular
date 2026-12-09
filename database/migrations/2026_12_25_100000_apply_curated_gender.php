<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Revisi 2026-12-09: the two women-only scholarships of the hand-checked list (u-Go, Glow & Lovely) get their gender
 * limit. Only these two curated entries are applied again; mentee data is never changed.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Artisan::call('scholarships:apply-curated', ['--apply' => true, '--only' => ['u-go', 'glow-and-lovely']]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Team data on the scholarship rows; the team edits it in the admin.
    }
};

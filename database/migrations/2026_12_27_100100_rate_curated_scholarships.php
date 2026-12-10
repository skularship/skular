<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Rating kualitas data (revisi 2026-12-10): the hand-checked scholarships get their automatic rating from the
 * curation confidence (tinggi 4, sedang 3, rendah 2). Only the rating columns are written; the curated data itself is
 * not applied again, and a rating an admin already gave is never replaced.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Artisan::call('scholarships:apply-curated', ['--apply' => true, '--rate-only' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Ratings are team data on the scholarship rows; the team changes them in the admin.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Permintaan Farhan 2026-12-09 (riset 50 beasiswa teratas): puts the hand-checked data of
 * `database/data/scholarships/curated.json` (berkas, tahapan, besaran dana dengan sumber) on every environment right
 * after deploy. Only rows whose name and level match are touched; mentee data is never changed.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Artisan::call('scholarships:apply-curated', ['--apply' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Revisi 2026-12-10: the hand-checked scholarships with a school grade, graduate, language score or group limit get
 * it (Garuda S1 luar negeri, BSI pelajar, Santri BAZNAS, Indonesia Bangkit). Only these curated entries are applied
 * again; mentee data is never changed.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Artisan::call('scholarships:apply-curated', ['--apply' => true, '--only' => ['garuda-s1-ln', 'bsi-pelajar', 'santri-baznas', 'indonesia-bangkit']]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Team data on the scholarship rows; the team edits it in the admin.
    }
};

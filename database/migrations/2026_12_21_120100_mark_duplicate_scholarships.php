<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Keputusan Farhan 2026-12-08 malam ("beberapa beasiswa double"): marks the duplicates once on every environment right
 * after deploy, so mentees stop seeing them before the first nightly scholarships:dedupe. Nothing is deleted.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Artisan::call('scholarships:dedupe');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Marks are plain columns on the scholarship rows; the team clears a wrong one with "Bukan duplikat".
    }
};

<?php

use App\Contracts\ScholarshipAudienceServiceInterface;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * Revisi 2026-12-11 (permintaan Farhan, cek seluruh database beasiswa terhadap kolom/filter terbaru): fill the empty
 * scope, destination country, province and campus columns of scholarships outside curated.json from
 * database/data/scholarships/audience.json. Rows an admin rated are left alone.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Test databases have none of these rows; the installer is covered by ProfilingPlaceTest.
        if (app()->runningUnitTests()) {
            return;
        }

        $result = app(ScholarshipAudienceServiceInterface::class)->apply(true);

        Log::info('scholarship audience: '.count($result['changed']).' rows, missing: '.implode('; ', $result['missing']));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Filled values stay: they are data, not schema.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Gelombang 2 batch 1 (keputusan Farhan 2026-12-10): installs the programmes researched from official sources
 * (Fulbright S2/S3, LPDP S2/S3, Australia Awards S2/S3, GKS Graduate S2/S3, KIP Kuliah, KSE, KAIST). An existing row
 * of the same programme is completed instead of doubled; a row that only looks similar is reported and left alone.
 * Rows an admin already rated are never touched, and mentee data is never changed.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // New rows would fill every test database; the installer itself is covered by CuratedScholarshipCreateTest.
        if (app()->runningUnitTests()) {
            return;
        }

        Artisan::call('scholarships:apply-curated', [
            '--apply' => true,
            '--create' => true,
            '--only' => [
                'fulbright-master', 'fulbright-doktor', 'lpdp-magister', 'lpdp-doktor', 'australia-awards-master',
                'australia-awards-doktor', 'gks-graduate-master', 'gks-graduate-doktor', 'kip-kuliah', 'kse', 'kaist-undergraduate',
            ],
        ]);

        Log::info('curated wave 2 batch 1: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

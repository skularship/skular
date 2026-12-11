<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Tugas 2 batch H (2026-12-11, antrean CSV dari admin): existing rows filled from their official pages: Latvian State
 * Scholarships S1/S2/S3 (VIAA), Danish Government Scholarship, TIPP (TICA Thailand), Beasiswa Pembangunan Jaya (IPB),
 * Kartu Sarjana Jepara, GrabScholar S1, SEMESTA SEVIMA, and Ernst Mach Grant ASEA-UNINET (Full PhD).
 * Update only: no row is created, admin-rated rows and mentee data are never touched.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Test databases have none of these rows; the installer itself is covered by CuratedScholarshipTest.
        if (app()->runningUnitTests()) {
            return;
        }

        Artisan::call('scholarships:apply-curated', [
            '--apply' => true,
            '--only' => [
                'latvia-state-s1', 'latvia-state-s2', 'latvia-state-s3', 'danish-government', 'tipp-tica',
                'pembangunan-jaya-ipb', 'kartu-sarjana-jepara', 'grabscholar-kuliah', 'semesta-sevima', 'ernst-mach-asea-uninet',
            ],
        ]);

        Log::info('curated tugas 2 batch H: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

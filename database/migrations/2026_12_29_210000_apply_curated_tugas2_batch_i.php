<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Tugas 2 batch I (2026-12-11, antrean CSV dari admin): staging rows named only "KAIST" get the checked KAIST data
 * (S1 undergraduate, S2 KGPS, S3 KPS from the KAIST graduate admission pages), and the MEXT undergraduate data also
 * fills the S1 rows (MEXT Embassy: Gakubu, Beasiswa Monbukagakusho S1): both programs take students already in college.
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
            '--only' => ['kaist-undergraduate', 'mext-undergraduate', 'kaist-graduate-s2', 'kaist-graduate-s3'],
        ]);

        Log::info('curated tugas 2 batch I: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

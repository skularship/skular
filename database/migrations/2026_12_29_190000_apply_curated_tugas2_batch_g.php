<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Tugas 2 batch G (2026-12-11, antrean CSV dari admin): existing rows filled from their official pages: Beasiswa Bakti
 * BCA, Amartha STEAM Fellowship, Arryman Scholarship (ISRSF - SOAS), MTCP Scholarship, SCG Sharing the Dream (Sarjana),
 * BeSMART Surabaya (Bantuan Biaya Perkuliahan), Cendekia BAZNAS Dalam Negeri, and NL Scholarship for its S1 row.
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
                'nl-scholarship', 'cendekia-baznas', 'bakti-bca', 'amartha-steam', 'arryman-soas', 'mtcp',
                'scg-sharing-the-dream', 'besmart-surabaya',
            ],
        ]);

        Log::info('curated tugas 2 batch G: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

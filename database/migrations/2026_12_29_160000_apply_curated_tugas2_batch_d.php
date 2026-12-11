<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Tugas 2 batch D (2026-12-11, antrean CSV dari admin): old rows with no curated data yet, written from the official
 * sources: Beasiswa OSC Medcom.id S2 (laman OSC Pascasarjana, siklus 2025), YBM BRILiaN Bright Scholarship (S1 PTN,
 * timeline 2026), and Bantuan Dana Pendidikan BAZNAS dan PP Muhammadiyah (S1, S2, S3; laman MSA 2025).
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
                'osc-medcom-s2', 'ybm-brilian-bright', 'baznas-ppm-sarjana', 'baznas-ppm-magister', 'baznas-ppm-doktor',
            ],
        ]);

        Log::info('curated tugas 2 batch D: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

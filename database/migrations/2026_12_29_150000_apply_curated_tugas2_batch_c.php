<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Tugas 2 batch C (2026-12-11, antrean CSV dari admin): old rows with no curated data yet, written from the official
 * sources: Beasiswa Riset BAZNAS (D4/S1, S2, S3; pengumuman 2026), Hubert H. Humphrey Fellowship (AMINEF), Prof. Stefan
 * Banach Programme (NAWA call 2026), and the JASSO Monbukagakusho Honors Scholarship.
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
                'baznas-riset-sarjana', 'baznas-riset-magister', 'baznas-riset-doktor', 'humphrey-fellowship', 'banach-nawa',
                'jasso-honors',
            ],
        ]);

        Log::info('curated tugas 2 batch C: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

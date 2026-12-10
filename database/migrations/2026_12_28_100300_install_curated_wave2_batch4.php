<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Gelombang 2 batch 4 (keputusan Farhan 2026-12-10, "lanjut dalam kuantitas yang banyak"): TaiwanICDF Higher Education
 * Scholarship S2/S3 and Knight-Hennessy Scholars S2/S3, all from official sources.
 * Same guard as batch 1: an existing row of the programme is completed, a look-alike is only reported, admin-rated rows
 * and mentee data are never touched.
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
                'taiwanicdf-master', 'taiwanicdf-doktor', 'knight-hennessy-master', 'knight-hennessy-doktor',
            ],
        ]);

        Log::info('curated wave 2 batch 4: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

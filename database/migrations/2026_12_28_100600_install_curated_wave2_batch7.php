<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Gelombang 2 batch 7 (2026-12-11): the S2 and S3 levels of three programmes that already sit on S1, from official
 * sources: Chinese Government Scholarship (China-Indonesia, Chinese embassy notice 2027/2028), Türkiye Bursları (YTB)
 * and Stipendium Hungaricum (2027/2028 documents). The rows carry the same name as the S1 row, so they join its card as
 * level badges instead of adding a card.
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
                'chinese-government-master', 'chinese-government-doktor', 'turkiye-burslari-master', 'turkiye-burslari-doktor',
                'stipendium-hungaricum-master', 'stipendium-hungaricum-doktor',
            ],
        ]);

        Log::info('curated wave 2 batch 7: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

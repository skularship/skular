<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Tugas 2 batch E (2026-12-11, antrean CSV dari admin): old rows with no curated data yet, written from the official
 * sources: FRF Scholarship (Jepang S1), JISPA Master's/PhD (IMF), BAZNAS DIY Riset S1/S2 dan S1, LPDP - France Master/
 * Doktor (IFI), ACYLS dan China-AUN (AUN), SEARCA S2/S3, Berani Cerdas Sulteng (D3-S3), Elemenesia, Youth Ekselensia
 * Scholarship, Tut Wuri Handayani, and IASP (kualifikasidikti).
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
                'fast-retailing-indonesia', 'jispa-master', 'jispa-phd', 'baznas-diy-riset-sarjana',
                'baznas-diy-riset-magister', 'baznas-diy-s1', 'lpdp-france-master', 'lpdp-france-doktor', 'acyls',
                'china-aun-s2', 'china-aun-s3', 'searca-full-s2', 'searca-full-s3', 'berani-cerdas-sulteng', 'elemenesia',
                'youth-ekselensia', 'tut-wuri-handayani', 'iasp',
            ],
        ]);

        Log::info('curated tugas 2 batch E: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

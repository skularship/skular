<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Tugas 2 batch B (2026-12-11, antrean CSV dari admin): old rows with no curated data yet, written from the official
 * sources: Van Deventer-Maas Indonesia (D3/D4/S1), Beasiswa Unggulan Magister and Doktor (pedoman 2026), Beasiswa
 * Perintis (SMA), Beasiswa ORBIT Hasri Ainun Habibie (SMA/S1), NRC Fellowship 2027 (S1/S2, correct name added), MOE
 * Taiwan Scholarship (S2/S3), Indofood Riset Nugraha (S1), and the exact name "MEXT Embassy: Research Student (S2/S3)".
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
                'van-deventer-maas', 'beasiswa-unggulan-magister', 'beasiswa-unggulan-doktor', 'beasiswa-perintis',
                'orbit-ainun-habibie', 'nrc-fellowship', 'moe-taiwan', 'indofood-riset-nugraha', 'mext-research-student',
            ],
        ]);

        Log::info('curated tugas 2 batch B: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

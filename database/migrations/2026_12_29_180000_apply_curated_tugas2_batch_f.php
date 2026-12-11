<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Tugas 2 batch F (2026-12-11, antrean CSV dari admin): programs for class 12 pupils that staging lists under the
 * study level they lead to (KIP Kuliah D3/D4/S1, ADik D4/S1, Beasiswa Perintis S1, GKS-U S1, u-Go S1) get the same
 * checked data; their class / gap-year limits keep current college students from a full match. Also Beasiswa Mahaghora
 * (Guidebook Batch 16) and Beasiswa Astra Politeknik Astra (PMB TA 2027/2028) from their official pages.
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
                'kip-kuliah', 'adik', 'beasiswa-perintis', 'gks-undergraduate', 'u-go', 'mahaghora', 'astra-politeknik',
            ],
        ]);

        Log::info('curated tugas 2 batch F: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

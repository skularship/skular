<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Gelombang 2 batch 3 (keputusan Farhan 2026-12-10, "lanjut dalam kuantitas yang banyak"): BIB Kemenag-LPDP Unggulan
 * Keagamaan S2/S3, ADik, MEXT Undergraduate, Gates Cambridge S2/S3, Schwarzman Scholars, ADB-Japan Scholarship Program,
 * VLIRUOS ICP Connect, Hong Kong PhD Fellowship Scheme, and IsDB Merit Scholarship (MSP), all from official sources.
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
                'bib-unggulan-keagamaan-magister', 'bib-unggulan-keagamaan-doktor', 'adik', 'mext-undergraduate',
                'gates-cambridge-master', 'gates-cambridge-doktor', 'schwarzman', 'adb-jsp', 'vliruos-icp-connect', 'hkpfs',
                'isdb-msp',
            ],
        ]);

        Log::info('curated wave 2 batch 3: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

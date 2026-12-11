<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Tugas 2 batch A (2026-12-11, antrean CSV dari admin): old rows whose programme is already curated on another level.
 * The curated entries now list the levels their own sources name (Bank Indonesia D4, Pertamina Sobat Bumi D4, MDJ D3,
 * Meratus D3/D4, Pemerintah Rusia S2/S3, Indonesia Maju S2, BCA Peduli D4, CIMB Niaga D4, Rumah Kepemimpinan D4, Guru
 * RPL D4, BPI D4, Glow & Lovely S1/D4) and the exact names of rows that did not read as the same programme (Türkiye
 * Burslari S2, HKPFS 2027/28, Fulbright Master dan PhD Indonesia, BPI Kemendikbud, LPDP (BIB) S1).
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
                'bank-indonesia', 'pertamina-sobat-bumi', 'mdj', 'meratus', 'rusia', 'indonesia-maju', 'bca-finance-peduli',
                'cimb-niaga', 'rumah-kepemimpinan', 'guru-rpl', 'bpi', 'glow-and-lovely', 'turkiye-burslari-master', 'hkpfs',
                'fulbright-doktor', 'indonesia-bangkit',
            ],
        ]);

        Log::info('curated tugas 2 batch A: '.trim(Artisan::output()));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The curated data is team data on the scholarship rows; the team edits it in the admin.
    }
};

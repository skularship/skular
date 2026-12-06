<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two new steps of the Daftar path (masukan mentee 2026-12-06, "cara daftar pakai Skular"): when the mentee read the
 * scholarship's requirements ("Baca Syaratnya") and when they first exported their Paket Daftar. Additive, nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarship_applications', function (Blueprint $table): void {
            $table->timestamp('requirements_read_at')->nullable();
            $table->timestamp('exported_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('scholarship_applications', function (Blueprint $table): void {
            $table->dropColumn(['requirements_read_at', 'exported_at']);
        });
    }
};

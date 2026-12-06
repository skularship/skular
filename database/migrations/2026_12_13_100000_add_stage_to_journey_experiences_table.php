<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the education stage an experience happened in (SMP, SMA/SMK, kuliah, kerja, ...), so mentees can add school
 * experiences too (masukan mentee 2026-12-06). Additive and nullable: old rows stay as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journey_experiences', function (Blueprint $table): void {
            $table->string('stage', 40)->nullable()->after('level');
        });
    }

    public function down(): void
    {
        Schema::table('journey_experiences', function (Blueprint $table): void {
            $table->dropColumn('stage');
        });
    }
};

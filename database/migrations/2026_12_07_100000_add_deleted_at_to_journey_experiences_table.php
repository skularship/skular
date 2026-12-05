<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soft delete for Langkah 1 experiences (revisi 2026-12-07): the mentee can remove an experience from the list,
 * the row stays in the database so nothing the mentee wrote is lost (AGENTS rule 9).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('journey_experiences', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('journey_experiences', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};

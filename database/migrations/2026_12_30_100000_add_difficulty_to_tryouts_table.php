<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Difficulty tier of a Try Out package (revisi 2026-12-11): easy / medium / pro / max. Additive with a default, so
 * the existing Set 1 packages become Medium.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tryouts', function (Blueprint $table): void {
            $table->string('difficulty', 16)->default('medium')->after('is_trial');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tryouts', function (Blueprint $table): void {
            $table->dropColumn('difficulty');
        });
    }
};

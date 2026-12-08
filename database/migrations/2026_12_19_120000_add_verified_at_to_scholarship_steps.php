<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verifikasi bertahap (keputusan Farhan 2026-12-08): a selection stage checked by the team against the official source
 * is locked, so the AI research never replaces the stages of that scholarship again.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('scholarship_steps', function (Blueprint $table): void {
            $table->timestamp('verified_at')->nullable()->after('source');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scholarship_steps', function (Blueprint $table): void {
            $table->dropColumn('verified_at');
        });
    }
};

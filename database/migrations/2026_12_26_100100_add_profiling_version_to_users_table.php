<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Profiling ulang (revisi 2026-12-10): the profiling version each mentee last answered (null = before version 2, so
 * every profiled mentee walks the profiling once more) and an optional language score answered in profiling.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('profiling_version')->nullable()->after('profile_completed_at');
            $table->string('language_score', 120)->nullable()->after('profiling_version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['profiling_version', 'language_score']);
        });
    }
};

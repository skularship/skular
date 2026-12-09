<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi 2026-12-09: a scholarship can be limited to one gender (null = everyone) and the mentee can tell theirs in
 * profiling (optional, null = not answered). Additive and nullable, so existing rows keep working. Dated before
 * 2026_12_23_100100 so a fresh database has the column before the curated data is applied.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'gender')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('gender', 20)->nullable()->after('age');
            });
        }

        if (! Schema::hasColumn('scholarships', 'gender')) {
            Schema::table('scholarships', function (Blueprint $table): void {
                $table->string('gender', 20)->nullable()->after('maximum_age');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'gender')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('gender');
            });
        }

        if (Schema::hasColumn('scholarships', 'gender')) {
            Schema::table('scholarships', function (Blueprint $table): void {
                $table->dropColumn('gender');
            });
        }
    }
};

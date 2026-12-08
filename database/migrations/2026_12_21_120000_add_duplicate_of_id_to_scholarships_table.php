<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan Farhan 2026-12-08 ("ada beasiswa yang double"): a scholarship row that repeats another one (same jenjang,
 * same name once normalised, or the same official page) points to the row that stays, and is hidden from mentees.
 * Rows are never deleted (aturan 9). Additive and nullable.
 */
return new class extends Migration
{
    /**
     * Add the column.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('scholarships', 'duplicate_of_id')) {
            Schema::table('scholarships', function (Blueprint $table): void {
                $table->unsignedBigInteger('duplicate_of_id')->nullable()->index();
                // Set by the team ("Bukan duplikat"): the nightly check never marks this row again.
                $table->boolean('not_duplicate')->default(false);
            });
        }
    }

    /**
     * Drop the column.
     */
    public function down(): void
    {
        Schema::table('scholarships', fn (Blueprint $table) => $table->dropColumn(['duplicate_of_id', 'not_duplicate']));
    }
};

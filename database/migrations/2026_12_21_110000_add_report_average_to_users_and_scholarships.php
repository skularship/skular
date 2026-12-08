<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan Farhan 2026-12-08 (profiling ikut jenjang): a student at SMP/SMA/SMK or in the first college semester has
 * no IPK yet, so the profile asks the average report grade (0-100) instead, and a scholarship can set a minimum
 * report grade next to the IPK minimum. Additive and nullable.
 */
return new class extends Migration
{
    /**
     * Add the columns.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'report_average')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->decimal('report_average', 5, 2)->nullable()->after('gpa');
            });
        }

        if (! Schema::hasColumn('scholarships', 'minimum_report')) {
            Schema::table('scholarships', function (Blueprint $table): void {
                $table->unsignedTinyInteger('minimum_report')->nullable()->after('minimum_value');
            });
        }
    }

    /**
     * Drop the columns.
     */
    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('report_average'));
        Schema::table('scholarships', fn (Blueprint $table) => $table->dropColumn('minimum_report'));
    }
};

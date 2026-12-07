<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Semester requirement (keputusan Farhan 2026-12-07): the mentee's current semester (null = not in college or not
 * answered) and the semester range a scholarship accepts (null on both = open to every semester).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedTinyInteger('current_semester')->nullable()->after('level');
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            $table->unsignedTinyInteger('min_semester')->nullable()->after('maximum_age');
            $table->unsignedTinyInteger('max_semester')->nullable()->after('min_semester');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn(['min_semester', 'max_semester']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('current_semester');
        });
    }
};

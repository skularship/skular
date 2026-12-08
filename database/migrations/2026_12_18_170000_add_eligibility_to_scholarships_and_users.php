<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data beasiswa yang lebih tepat (keputusan Farhan 2026-12-08, opsi A + B): what a scholarship limits besides level,
 * GPA, age and semester (study fields, PTN/PTS, specific campuses, provinces), who checked those limits, and the
 * mentee answers they are matched against (campus, campus type, study field, major, province). Additive only.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->json('study_fields')->nullable()->after('max_semester');
            $table->json('campus_types')->nullable()->after('study_fields');
            $table->json('campuses')->nullable()->after('campus_types');
            $table->json('provinces')->nullable()->after('campuses');
            $table->string('eligibility_source', 10)->nullable()->after('provinces');
            $table->timestamp('eligibility_checked_at')->nullable()->after('eligibility_source');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('campus_type', 20)->nullable()->after('current_semester');
            $table->string('campus_name', 120)->nullable()->after('campus_type');
            $table->string('study_field', 30)->nullable()->after('campus_name');
            $table->string('major', 120)->nullable()->after('study_field');
            $table->string('province', 60)->nullable()->after('major');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['campus_type', 'campus_name', 'study_field', 'major', 'province']);
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn(['study_fields', 'campus_types', 'campuses', 'provinces', 'eligibility_source', 'eligibility_checked_at']);
        });
    }
};

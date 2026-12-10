<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi 2026-12-10 (celah profiling dan data beasiswa): the mentee's school grade and graduation year, and the
 * scholarship limits they are matched with (accepted school grades, graduates up to N years, minimum language
 * scores, groups the scholarship is only for). Additive and nullable. Dated before 2026_12_23_100100 so a fresh
 * database has the columns before the curated data is applied.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'school_grade')) {
                $table->unsignedTinyInteger('school_grade')->nullable()->after('current_semester');
            }

            if (! Schema::hasColumn('users', 'graduation_year')) {
                $table->unsignedSmallInteger('graduation_year')->nullable()->after('school_grade');
            }
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            if (! Schema::hasColumn('scholarships', 'school_grades')) {
                $table->json('school_grades')->nullable()->after('max_semester');
            }

            if (! Schema::hasColumn('scholarships', 'max_graduate_years')) {
                $table->unsignedTinyInteger('max_graduate_years')->nullable()->after('school_grades');
            }

            if (! Schema::hasColumn('scholarships', 'language_minimums')) {
                $table->json('language_minimums')->nullable()->after('max_graduate_years');
            }

            if (! Schema::hasColumn('scholarships', 'special_groups')) {
                $table->json('special_groups')->nullable()->after('language_minimums');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['school_grade', 'graduation_year']);
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn(['school_grades', 'max_graduate_years', 'language_minimums', 'special_groups']);
        });
    }
};

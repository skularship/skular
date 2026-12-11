<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Destination country, double funding and disability (permintaan Farhan 2026-12-11): what a scholarship says about
 * where the study takes place, whether it may be held together with another scholarship, and whether it has a lane
 * for students with a disability; plus the mentee's optional answers to the same. Additive and nullable.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->json('destination_countries')->nullable()->after('provinces');
            $table->string('double_funding', 20)->nullable()->after('destination_countries');
            $table->boolean('disability_lane')->default(false)->after('double_funding');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->json('desired_countries')->nullable()->after('desired_location');
            $table->boolean('other_scholarship')->nullable()->after('has_sktm');
            $table->boolean('has_disability')->nullable()->after('gender');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn(['destination_countries', 'double_funding', 'disability_lane']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['desired_countries', 'other_scholarship', 'has_disability']);
        });
    }
};

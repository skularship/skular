<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the month a scholarship usually opens (1-12), set by the team, for the Kalender Beasiswa when this year's
 * dates are not announced yet. Additive and nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->unsignedTinyInteger('usual_open_month')->nullable()->after('closing_date');
        });
    }

    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn('usual_open_month');
        });
    }
};

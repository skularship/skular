<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Display preferences of the mentee (revisi 2026-12-05): text size of the app (compact | normal | large) and
 * whether page tours open by themselves (default on). Additive only.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'ui_density')) {
                $table->string('ui_density', 10)->default('normal');
            }

            if (! Schema::hasColumn('users', 'tours_enabled')) {
                $table->boolean('tours_enabled')->default(true);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['ui_density', 'tours_enabled']);
        });
    }
};

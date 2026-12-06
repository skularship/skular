<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi 2026-12-06: remember when a mentee picked a text size themselves. Until then phones get the small size
 * by default (App\Enums\UiDensity::Auto), so the screen feels roomy. Additive and nullable.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'ui_density_chosen_at')) {
                $table->timestamp('ui_density_chosen_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('ui_density_chosen_at');
        });
    }
};

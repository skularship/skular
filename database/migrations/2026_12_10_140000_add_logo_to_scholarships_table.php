<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scholarship logo (keputusan Farhan 2026-12-05): the AI picks it from the official page by default, Admin Product can
 * upload or replace it. Shown small, only to identify the scholarship, always with the "tidak berafiliasi" note.
 * Additive and nullable: scholarships without a logo keep the branded placeholder.
 */
return new class extends Migration
{
    /**
     * Add the logo columns.
     */
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->string('logo_path')->nullable()->after('image_path');
            $table->string('logo_source', 10)->nullable()->after('logo_path');
            $table->string('logo_source_url', 500)->nullable()->after('logo_source');
            $table->timestamp('logo_fetched_at')->nullable()->after('logo_source_url');
        });
    }

    /**
     * Drop the logo columns.
     */
    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn(['logo_path', 'logo_source', 'logo_source_url', 'logo_fetched_at']);
        });
    }
};

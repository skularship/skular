<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AI research of a scholarship (revisi 2026-12-06): the berkas checklist the AI read from the official source, the
 * sources and official files (guidebook, juknis) it found, and when it last refreshed. Reports get the moment the
 * AI read them and the moment they went to the team; applications get the moment the mentee saved the checklist.
 * Additive only: existing data is untouched.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            if (! Schema::hasColumn('scholarships', 'research_documents')) {
                $table->json('research_documents')->nullable();
                $table->json('research_sources')->nullable();
                $table->json('research_files')->nullable();
                $table->string('research_status', 20)->nullable();
                $table->timestamp('research_started_at')->nullable();
                $table->timestamp('researched_at')->nullable();
            }
        });

        Schema::table('scholarship_info_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('scholarship_info_reports', 'ai_read_at')) {
                $table->timestamp('ai_read_at')->nullable();
                $table->timestamp('escalated_at')->nullable();
            }
        });

        Schema::table('scholarship_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('scholarship_applications', 'documents_confirmed_at')) {
                $table->timestamp('documents_confirmed_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropColumn(['research_documents', 'research_sources', 'research_files', 'research_status', 'research_started_at', 'researched_at']);
        });

        Schema::table('scholarship_info_reports', function (Blueprint $table) {
            $table->dropColumn(['ai_read_at', 'escalated_at']);
        });

        Schema::table('scholarship_applications', function (Blueprint $table) {
            $table->dropColumn('documents_confirmed_at');
        });
    }
};

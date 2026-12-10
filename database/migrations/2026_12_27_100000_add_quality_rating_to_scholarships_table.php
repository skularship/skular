<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rating kualitas data beasiswa (revisi 2026-12-10, keputusan Farhan): every scholarship carries a 1-5 rating of how
 * trustworthy its data is, from the curation (automatic) or from an admin who checked it. An admin rating of 3 or more
 * locks the data from the AI research; 1-2 lets the AI research it again. Every rating is also kept in an append-only
 * log so the team can see who rated what and when.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->unsignedTinyInteger('quality_rating')->nullable()->after('deep_research_attempts');
            $table->string('quality_source', 20)->nullable()->after('quality_rating');
            $table->timestamp('quality_rated_at')->nullable()->after('quality_source');
            $table->foreignId('quality_rated_by')->nullable()->after('quality_rated_at')->constrained('users')->nullOnDelete();
            $table->text('quality_note')->nullable()->after('quality_rated_by');
        });

        Schema::create('scholarship_quality_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scholarship_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('source', 20);
            $table->text('note')->nullable();
            $table->unsignedInteger('reports_count')->default(0);
            $table->timestamps();

            $table->index(['scholarship_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scholarship_quality_ratings');

        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quality_rated_by');
            $table->dropColumn(['quality_rating', 'quality_source', 'quality_rated_at', 'quality_note']);
        });
    }
};

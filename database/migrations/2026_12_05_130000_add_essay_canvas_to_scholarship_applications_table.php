<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free essay canvas (revisi 2026-12-05): besides the six blocks, the mentee can write the whole essay in one box.
 * The canvas is stored apart from the blocks, so switching modes never overwrites block text. Additive only.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('scholarship_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('scholarship_applications', 'essay_mode')) {
                $table->string('essay_mode', 10)->default('blocks');
                $table->longText('essay_canvas')->nullable();
                $table->foreignId('essay_canvas_draft_id')->nullable()->constrained('journey_ai_drafts')->nullOnDelete();
                $table->unsignedTinyInteger('essay_canvas_originality')->nullable();
                $table->timestamp('essay_canvas_done_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scholarship_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('essay_canvas_draft_id');
            $table->dropColumn(['essay_mode', 'essay_canvas', 'essay_canvas_originality', 'essay_canvas_done_at']);
        });
    }
};

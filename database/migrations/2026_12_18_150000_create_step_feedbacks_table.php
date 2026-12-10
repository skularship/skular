<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback T1 (keputusan Farhan 2026-12-08): one-tap "Jelas / Bingung" under every step sheet on Daftar, so the team
 * sees which step confuses mentees. One row per mentee per chosen scholarship and step, the latest answer wins.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // The first production run failed on MySQL after the table was created (auto unique index name > 64 chars),
        // leaving an empty, unrecorded table. Drop it only when empty so the migration can run again safely.
        if (Schema::hasTable('step_feedbacks')) {
            if (DB::table('step_feedbacks')->exists()) {
                return;
            }

            Schema::drop('step_feedbacks');
        }

        Schema::create('step_feedbacks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scholarship_application_id')->constrained()->cascadeOnDelete();
            $table->string('step_key', 32);
            $table->string('verdict', 16);
            $table->timestamps();

            $table->unique(['user_id', 'scholarship_application_id', 'step_key'], 'step_feedbacks_user_app_step_unique');
            $table->index(['step_key', 'verdict', 'updated_at'], 'step_feedbacks_step_verdict_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('step_feedbacks');
    }
};

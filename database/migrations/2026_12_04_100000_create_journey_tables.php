<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the Kenali Diri journey tables (ESTAFET learning flow).
     *
     * journey_experiences holds one STAR+L experience per row, journey_answers
     * one answer per mentee per question key (Langkah 2 and 3), and
     * journey_ai_drafts every AI draft or tidy suggestion. Drafts are kept
     * apart from answers on purpose: an AI text never becomes a mentee answer
     * until the mentee rewrites and saves it, and the server measures how much
     * of the saved text is the mentee's own words against these drafts.
     *
     * Every step is guarded so the migration can be re-run after a partial
     * failure on MySQL, which does not roll back DDL: the first deploy stopped
     * on a 65-character default index name in application_stage_results and
     * left the earlier tables (and that table without its keys) behind.
     */
    public function up(): void
    {
        if (! Schema::hasTable('journey_experiences')) {
            Schema::create('journey_experiences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('category')->nullable();
                $table->string('name')->nullable();
                $table->string('role')->nullable();
                $table->string('level')->nullable();
                $table->string('year', 8)->nullable();
                $table->string('status')->nullable();
                $table->text('situation')->nullable();
                $table->text('task')->nullable();
                $table->text('action')->nullable();
                $table->text('result')->nullable();
                $table->text('lesson')->nullable();
                $table->string('evidence')->nullable();
                $table->boolean('is_champion')->default(false);
                $table->unsignedTinyInteger('champion_position')->nullable();
                // Per STAR+L part: {"aksi": {"originality": 72, "ai_draft_id": 3}}.
                $table->json('assist')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'is_champion']);
            });
        }

        if (! Schema::hasTable('journey_ai_drafts')) {
            Schema::create('journey_ai_drafts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                // question | experience | essay
                $table->string('subject_type', 20);
                // Question key, "<experience id>.<part>" or "<application id>.<block>".
                $table->string('subject_key', 120);
                // draft (M3/M4) | tidy (M2)
                $table->string('kind', 10);
                $table->text('body');
                $table->json('facts')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'subject_type', 'subject_key']);
            });
        }

        if (! Schema::hasTable('journey_answers')) {
            Schema::create('journey_answers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('question_key', 60);
                $table->text('body');
                // self | ai (the mentee started from an AI text and rewrote it)
                $table->string('mode', 10)->default('self');
                $table->foreignId('journey_ai_draft_id')->nullable()->constrained()->nullOnDelete();
                // Percent of the answer in the mentee's own words (null = no AI text involved).
                $table->unsignedTinyInteger('originality')->nullable();
                $table->unsignedInteger('attempts')->default(1);
                $table->timestamps();

                $table->unique(['user_id', 'question_key']);
            });
        }

        if (! Schema::hasTable('journey_ai_usages')) {
            Schema::create('journey_ai_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->date('usage_date');
                $table->unsignedInteger('used')->default(0);
                $table->timestamps();

                $table->unique(['user_id', 'usage_date']);
            });
        }

        if (! Schema::hasTable('essay_blocks')) {
            Schema::create('essay_blocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('scholarship_application_id')->constrained()->cascadeOnDelete();
                $table->string('block_key', 30);
                $table->text('body')->nullable();
                $table->boolean('is_done')->default(false);
                $table->foreignId('journey_ai_draft_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedTinyInteger('originality')->nullable();
                $table->timestamps();

                $table->unique(['scholarship_application_id', 'block_key']);
            });
        }

        // A partial run left this table without its unique key and foreign key.
        // It cannot hold mentee data yet (the migration never finished), so an
        // empty leftover is rebuilt; a non-empty one is left untouched.
        if (Schema::hasTable('application_stage_results') && DB::table('application_stage_results')->doesntExist()) {
            Schema::drop('application_stage_results');
        }

        if (! Schema::hasTable('application_stage_results')) {
            Schema::create('application_stage_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('scholarship_application_id')->constrained()->cascadeOnDelete();
                $table->string('stage', 80);
                // lolos | tidak
                $table->string('outcome', 10);
                $table->timestamps();

                // Explicit name: the default one is 65 characters, over MySQL's 64 limit.
                $table->unique(['scholarship_application_id', 'stage'], 'app_stage_results_application_stage_unique');
            });
        }

        if (! Schema::hasTable('xp_events')) {
            Schema::create('xp_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                // Idempotency key, e.g. "experience:12:aksi" or "answer:ikigai.suka".
                $table->string('source', 120);
                $table->unsignedSmallInteger('points');
                $table->timestamp('created_at')->nullable();

                $table->unique(['user_id', 'source']);
                $table->index(['user_id', 'created_at']);
            });
        }

        if (! Schema::hasColumn('scholarship_applications', 'test_score')) {
            Schema::table('scholarship_applications', function (Blueprint $table) {
                $table->string('test_score', 40)->nullable();
            });
        }
    }

    /**
     * Drop the journey tables.
     */
    public function down(): void
    {
        if (Schema::hasColumn('scholarship_applications', 'test_score')) {
            Schema::table('scholarship_applications', function (Blueprint $table) {
                $table->dropColumn('test_score');
            });
        }

        Schema::dropIfExists('xp_events');
        Schema::dropIfExists('application_stage_results');
        Schema::dropIfExists('essay_blocks');
        Schema::dropIfExists('journey_ai_usages');
        Schema::dropIfExists('journey_answers');
        Schema::dropIfExists('journey_ai_drafts');
        Schema::dropIfExists('journey_experiences');
    }
};

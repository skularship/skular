<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Live Mentor AI (revisi 2026-12-05): answer-style preferences on users, one metadata row per question (no question or
 * answer text, used for the daily Diamond tier and the behaviour data) and the feedback after a session.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->json('mentor_preferences')->nullable()->after('promo_banner_enabled');
        });

        Schema::create('live_mentor_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('session_uuid');
            $table->string('context_type', 40);
            $table->string('context_ref', 80)->nullable();
            $table->string('template_key', 40)->nullable();
            $table->unsignedSmallInteger('question_chars')->default(0);
            $table->unsignedInteger('answer_chars')->nullable();
            $table->unsignedSmallInteger('cost')->default(0);
            $table->string('status', 16)->default('pending');
            $table->string('coin_reference', 80)->nullable();
            $table->boolean('used_profile')->default(false);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['context_type', 'created_at']);
        });

        Schema::create('live_mentor_feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('session_uuid');
            $table->string('context_type', 40)->nullable();
            $table->string('rating', 16);
            $table->json('tags')->nullable();
            $table->string('note', 300)->nullable();
            $table->unsignedSmallInteger('answers_count')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'session_uuid']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_mentor_feedback');
        Schema::dropIfExists('live_mentor_messages');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('mentor_preferences');
        });
    }
};

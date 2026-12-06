<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi 2026-12-06: "Seberapa cocok sama dirimu?" after profiling/matching (recommendations) and after a match
 * check on one scholarship. One row per mentee per place (and scholarship), the latest rating wins.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('match_feedbacks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('context', 20);
            $table->foreignId('scholarship_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->timestamps();

            $table->index(['context', 'created_at']);
            $table->index(['user_id', 'context', 'scholarship_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_feedbacks');
    }
};

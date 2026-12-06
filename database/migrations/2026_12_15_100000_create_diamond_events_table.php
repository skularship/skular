<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free Diamond events set by the team (revisi 2026-12-06 malam, Farhan): what a mentee does to get free Diamond,
 * where the event shows (places) and when. Live only once a second approver has approved it.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('diamond_events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('body', 400)->nullable();
            $table->unsignedInteger('reward');
            $table->json('places');
            $table->unsignedInteger('max_claims')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('diamond_events');
    }
};

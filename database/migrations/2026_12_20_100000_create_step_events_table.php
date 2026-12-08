<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Objektif 3 (iterasi harian, P1 2026-12-08): one row per meaningful action on a Daftar step (open the sheet, download
 * the Paket Daftar, click through to the official site). Only ids, the step key and the time, no text.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('step_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scholarship_application_id')->nullable()->constrained()->nullOnDelete();
            $table->string('step_key', 32);
            $table->string('event', 24);
            $table->timestamp('created_at')->nullable();

            $table->index(['event', 'step_key', 'created_at'], 'step_events_event_step_idx');
            $table->index(['user_id', 'step_key', 'event'], 'step_events_user_step_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('step_events');
    }
};

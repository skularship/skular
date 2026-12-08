<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Objektif 3 (iterasi harian, P1 2026-12-08): one row per meaningful action on a Daftar step (open the sheet, download
 * the Paket Daftar, click through to the official site). Only ids, the step key and the time, no text.
 *
 * Idempotent (fix V2.16.1): MySQL DDL is not transactional, so a run that failed after CREATE TABLE left the table
 * without a `migrations` row and every rerun stopped at "1050 Table already exists". When the table is already there,
 * only the missing indexes are added; foreign keys are left as they are (the table holds ids only, pruned by
 * behavior:prune).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('step_events')) {
            $this->addMissingIndexes();

            return;
        }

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
     * Adds the two lookup indexes to a table left behind by a partial run.
     */
    private function addMissingIndexes(): void
    {
        $indexes = [
            'step_events_event_step_idx' => ['event', 'step_key', 'created_at'],
            'step_events_user_step_idx' => ['user_id', 'step_key', 'event'],
        ];

        foreach ($indexes as $name => $columns) {
            if (Schema::hasIndex('step_events', $name)) {
                continue;
            }

            Schema::table('step_events', function (Blueprint $table) use ($name, $columns): void {
                $table->index($columns, $name);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('step_events');
    }
};

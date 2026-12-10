<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Objektif 3 (P1 2026-12-08): the daily completion snapshot per Daftar step (steps:snapshot, 23:50 WIB), so the team sees
 * which step mentees finish, get stuck on, or find confusing, day by day. Aggregates only.
 *
 * Idempotent (fix V2.16.1): skipped when the table already exists, because a failed MySQL run can leave it behind
 * without a `migrations` row.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('step_daily_snapshots')) {
            return;
        }

        Schema::create('step_daily_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            $table->string('step_key', 32);
            $table->unsignedInteger('on_path')->default(0);
            $table->unsignedInteger('done')->default(0);
            $table->unsignedInteger('current')->default(0);
            $table->unsignedInteger('opened')->default(0);
            $table->unsignedInteger('stuck')->default(0);
            $table->unsignedInteger('confused')->default(0);
            $table->timestamps();

            $table->unique(['date', 'step_key'], 'step_daily_snapshots_date_step_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('step_daily_snapshots');
    }
};

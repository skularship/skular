<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-scholarship completion of every Daftar step (keputusan Farhan 2026-12-09: "berapa banyak orang yang
 * menyelesaikan langkah-langkah setiap beasiswanya"). Written by `php artisan steps:snapshot` next to the overall
 * step_daily_snapshots, aggregates only (no mentee id). Pseudo keys: `_all` = applications with every step done.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('scholarship_step_snapshots')) {
            return;
        }

        Schema::create('scholarship_step_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            $table->unsignedBigInteger('scholarship_id');
            $table->string('step_key', 32);
            $table->unsignedInteger('on_path')->default(0);
            $table->unsignedInteger('done')->default(0);
            $table->unsignedInteger('current')->default(0);
            $table->timestamps();

            $table->unique(['date', 'scholarship_id', 'step_key'], 'scholarship_step_snapshots_unique');
            $table->index('scholarship_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scholarship_step_snapshots');
    }
};

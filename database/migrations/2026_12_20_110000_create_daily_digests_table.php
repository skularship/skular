<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Objektif 3 (keputusan Farhan 2026-12-08 "Admin + agent malam"): one row per WIB day with the five things to fix
 * first, built from explicit feedback (Bingung, tiket, aduan info) and behaviour (langkah macet, AI gagal) by
 * `php artisan digest:daily`. Read by the dashboard and the nightly repair agent. Aggregates only, no mentee id.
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
        if (Schema::hasTable('daily_digests')) {
            return;
        }

        Schema::create('daily_digests', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->unique();
            $table->json('items');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_digests');
    }
};

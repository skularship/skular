<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where each event type of the dashboard.skularship.com sync left off (revisi 2026-12-06), so a run only sends
 * new rows and history is never re-sent past the dashboard's duplicate window.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dashboard_sync_cursors', function (Blueprint $table) {
            $table->string('type', 32)->primary();
            $table->timestamp('synced_until')->nullable();
            $table->unsignedBigInteger('sent_total')->default(0);
            $table->timestamp('last_success_at')->nullable();
            $table->string('last_error', 191)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dashboard_sync_cursors');
    }
};

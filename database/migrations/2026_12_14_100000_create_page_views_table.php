<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Behaviour tracking (revisi 2026-12-05): one row per full page view (also wire:navigate), first-party only and
 * without IP, with the traffic source, the previous page (flows) and the visible time sent back by the browser.
 * Users get their first-touch acquisition source.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('visit_key', 40)->index();
            $table->string('path', 191);
            $table->string('route_name', 96)->nullable();
            $table->string('previous_path', 191)->nullable();
            $table->string('source', 40)->default('direct');
            $table->string('referrer_host', 120)->nullable();
            $table->string('utm_campaign', 80)->nullable();
            $table->string('device', 10)->default('desktop');
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamp('viewed_at')->index();

            $table->index(['user_id', 'viewed_at']);
            $table->index(['route_name', 'viewed_at']);
            $table->index(['source', 'viewed_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('acquisition_source', 40)->nullable();
            $table->string('acquisition_campaign', 80)->nullable();
            $table->string('acquisition_landing', 191)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['acquisition_source', 'acquisition_campaign', 'acquisition_landing']);
        });

        Schema::dropIfExists('page_views');
    }
};

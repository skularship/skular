<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Notifications for mentees (revisi 2026-12-05): the bell at the top right lists what the team posts (Event, Promo,
     * Fitur baru, Info) between optional start/end dates. `users.notices_seen_at` marks when the mentee last opened the
     * bell, so the badge counts only newer notices. Additive.
     */
    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('category', 20)->default('info');
            $table->string('title', 120);
            $table->string('body', 400)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('cta_label', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'starts_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'notices_seen_at')) {
                $table->timestamp('notices_seen_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notices');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notices_seen_at');
        });
    }
};

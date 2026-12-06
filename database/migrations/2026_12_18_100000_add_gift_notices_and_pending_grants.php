<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gifts from the team (revisi 2026-12-06): personal bell notices (notices.user_id), the moment the mentee last saw
 * the gift celebration (users.gifts_seen_at), and grants waiting for an email that has no verified account yet
 * (pending_grants, applied once by AdminGrantService::applyPendingGrants()). Additive only.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('gifts_seen_at')->nullable();
        });

        Schema::create('pending_grants', function (Blueprint $table) {
            $table->id();
            $table->string('email')->index();
            $table->unsignedInteger('pro_days')->nullable();
            $table->boolean('pro_limited')->default(true);
            $table->unsignedInteger('diamond')->nullable();
            $table->string('reason', 300);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pending_grants');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('gifts_seen_at');
        });

        Schema::table('notices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};

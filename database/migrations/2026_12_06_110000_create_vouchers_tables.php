<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vouchers (revisi 2026-12-06): codes the team publishes for mentees to claim, the vouchers each mentee owns (from a
 * claimed code or the gacha / mini game at checkout), the spins (max per day), and the voucher an order used.
 * Additive only.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('voucher_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('label', 120)->nullable();
            $table->unsignedTinyInteger('percent');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('max_claims')->nullable();
            $table->unsignedInteger('claimed_count')->default(0);
            $table->unsignedSmallInteger('valid_hours')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('voucher_code_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 24)->unique();
            $table->unsignedTinyInteger('percent');
            $table->string('source', 20);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'used_at']);
        });

        Schema::create('voucher_spins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('game', 20);
            $table->unsignedTinyInteger('percent')->nullable();
            $table->foreignId('user_voucher_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'user_voucher_id')) {
                $table->foreignId('user_voucher_id')->nullable()->constrained()->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_voucher_id');
        });

        Schema::dropIfExists('voucher_spins');
        Schema::dropIfExists('user_vouchers');
        Schema::dropIfExists('voucher_codes');
    }
};

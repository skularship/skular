<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Referral program (revisi 2026-12-10, Farhan): a mentee may rename their code a few times while nobody used it,
 * a Pro referrer earns a commission on each paid order made with their code, and asks for a payout from a minimum.
 * Additive only; both new tables are append-style (rows change status, never deleted).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('referral_codes', function (Blueprint $table) {
            $table->unsignedTinyInteger('changes_used')->default(0)->after('code');
        });

        Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('order_amount');
            $table->unsignedTinyInteger('percent');
            $table->unsignedInteger('amount');
            $table->timestamps();
            $table->index(['referrer_user_id', 'created_at']);
        });

        Schema::create('referral_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('method', 40);
            $table->string('account_name', 100);
            $table->string('account_number', 40);
            $table->string('status', 20)->default('pending')->index();
            $table->string('admin_note', 500)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('referral_payouts');
        Schema::dropIfExists('referral_commissions');

        Schema::table('referral_codes', function (Blueprint $table) {
            $table->dropColumn('changes_used');
        });
    }
};

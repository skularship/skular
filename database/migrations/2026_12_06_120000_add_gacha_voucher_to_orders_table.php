<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi 2026-12-06: the gacha discount is an extra discount ("diskon tambahan") that stacks with a voucher and a
 * referral code, so an order keeps it apart from user_voucher_id.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('orders', 'gacha_voucher_id')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('gacha_voucher_id')->nullable()->after('user_voucher_id')->constrained('user_vouchers')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('orders', 'gacha_voucher_id')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('gacha_voucher_id');
        });
    }
};

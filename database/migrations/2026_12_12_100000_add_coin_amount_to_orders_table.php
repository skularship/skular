<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Isi Diamond sesukamu (revisi 2026-12-05): a custom top-up stores the hand-picked Diamond amount on the order, so the
 * webhook credits exactly what was paid for. Additive and nullable: pack and Pro orders keep null.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('coin_amount')->nullable()->after('gacha_voucher_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('coin_amount');
        });
    }
};

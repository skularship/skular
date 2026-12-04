<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Koin Skular (revisi 2026-12-06): the wallet balance on users, an append-only ledger of every change, and coin packs
 * as products (products.coin_amount; a product with coins is a top-up, never a Pro plan). 1 Koin = Rp100.
 * Additive only.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'coin_balance')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedInteger('coin_balance')->default(0);
            });
        }

        Schema::create('coin_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('amount');
            $table->unsignedInteger('balance_after');
            $table->string('reason', 40);
            $table->string('reference', 120)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'reference']);
            $table->index(['user_id', 'reason', 'created_at']);
        });

        if (! Schema::hasColumn('products', 'coin_amount')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedInteger('coin_amount')->nullable();
            });
        }

        $now = now();

        foreach ([
            ['koin_100', 'Koin 100', 10000, 100],
            ['koin_260', 'Koin 260 (bonus 10)', 25000, 260],
            ['koin_550', 'Koin 550 (bonus 50)', 50000, 550],
            ['koin_1150', 'Koin 1.150 (bonus 150)', 100000, 1150],
        ] as [$code, $name, $price, $coins]) {
            if (DB::table('products')->where('code', $code)->exists()) {
                continue;
            }

            DB::table('products')->insert([
                'code' => $code,
                'name' => $name,
                'price_normal' => $price,
                'price_launching' => null,
                'duration_days' => 0,
                'is_active' => true,
                'coin_amount' => $coins,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coin_transactions');
    }
};

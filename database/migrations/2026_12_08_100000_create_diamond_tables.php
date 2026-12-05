<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Diamond Skular (revisi 2026-12-08): redemptions from the Diamond shop, a daily AI bonus on journey_ai_usages, and
 * the new Diamond packs with abstract prices. The old "Koin" packs are switched off (is_active = false), never
 * deleted, so past orders keep their product. Additive only.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('diamond_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('item', 40);
            $table->unsignedInteger('cost');
            $table->string('status', 20)->default('pending');
            $table->text('note')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        if (! Schema::hasColumn('journey_ai_usages', 'bonus')) {
            Schema::table('journey_ai_usages', function (Blueprint $table) {
                $table->unsignedInteger('bonus')->default(0);
            });
        }

        $now = now();

        DB::table('products')->whereIn('code', ['koin_100', 'koin_260', 'koin_550', 'koin_1150'])->update(['is_active' => false, 'updated_at' => $now]);

        foreach ([
            ['diamond_88', 'Diamond 88', 9900, 88],
            ['diamond_238', 'Diamond 238', 24900, 238],
            ['diamond_498', 'Diamond 498', 49900, 498],
            ['diamond_1088', 'Diamond 1.088', 99900, 1088],
        ] as [$code, $name, $price, $diamonds]) {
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
                'coin_amount' => $diamonds,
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
        Schema::dropIfExists('diamond_redemptions');
    }
};

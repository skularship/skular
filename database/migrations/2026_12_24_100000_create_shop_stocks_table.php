<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stock of the limited Diamond shop items (keputusan Farhan 2026-12-09: "atur stok kelangkaan event berbayar dan
 * private coaching, mulai dicoba sekarang"). One row per config('coins.shop') key: open or not, how many seats are
 * left (null = unlimited), a short batch label, and an optional event the seat belongs to. Additive only; the two
 * existing request items start closed with no stock, so nothing changes until the team opens them.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shop_stocks', function (Blueprint $table) {
            $table->id();
            $table->string('item', 60)->unique();
            $table->boolean('is_open')->default(false);
            $table->unsignedInteger('stock')->nullable();
            $table->string('label', 120)->nullable();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('closes_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();

        foreach (['private_event', 'coaching'] as $item) {
            DB::table('shop_stocks')->insert(['item' => $item, 'is_open' => false, 'stock' => 0, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_stocks');
    }
};

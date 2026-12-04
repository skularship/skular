<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Statements of the "Benar atau Mitos?" game (revisi 2026-12-05), managed in Filament (Materi & Latihan > Soal Game) instead
     * of config/game.php. While fewer than config('game.min_statements') are active, the game keeps using the built-in
     * statements from the config. Additive.
     */
    public function up(): void
    {
        Schema::create('game_statements', function (Blueprint $table) {
            $table->id();
            $table->string('text', 240);
            $table->boolean('is_true')->default(true);
            $table->string('explanation', 400);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('game_statements');
    }
};

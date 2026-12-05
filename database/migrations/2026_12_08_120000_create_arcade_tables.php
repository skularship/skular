<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('game_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('game_slug', 40);
            $table->unsignedBigInteger('score');
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['game_slug', 'created_at', 'score']);
            $table->index(['user_id', 'game_slug', 'score']);
        });

        Schema::create('game_inventories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('game_slug', 40);
            $table->string('item_key', 60);
            $table->unsignedTinyInteger('level')->default(1);
            $table->unsignedInteger('quantity')->default(0);
            $table->boolean('equipped')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'game_slug', 'item_key']);
            $table->index(['user_id', 'game_slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('game_inventories');
        Schema::dropIfExists('game_scores');
    }
};

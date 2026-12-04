<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Testimonials for the Toko (Premium) page (revisi 2026-12-05): real quotes the team posts in Filament, each with
     * the owner's permission (`has_permission`). Nothing is shown until at least one active, permitted quote exists.
     * Additive.
     */
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('context', 120)->nullable();
            $table->string('quote', 600);
            $table->string('source', 80)->nullable();
            $table->boolean('has_permission')->default(false);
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
        Schema::dropIfExists('testimonials');
    }
};

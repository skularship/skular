<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Learning videos per Daftar step (keputusan Farhan 2026-12-09), e.g. the "Kelas esai" series on the esai step.
 * YouTube/Drive links played inside Skular like event recordings.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('step_videos', function (Blueprint $table) {
            $table->id();
            $table->string('step_key', 32)->index();
            $table->string('series', 120)->nullable();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('video_url', 255);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_pro')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('step_videos');
    }
};

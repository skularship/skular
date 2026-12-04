<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the landing announcement table.
     *
     * Short messages for the rotating bar at the very top of the landing page
     * (promo, new feature, event), managed by the team in Filament so no
     * developer is needed to change them. Optional link and time window.
     */
    public function up(): void
    {
        Schema::create('landing_announcements', function (Blueprint $table) {
            $table->id();
            $table->string('message', 160);
            $table->string('link_url', 500)->nullable();
            $table->string('link_label', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    /**
     * Drop the landing announcement table.
     */
    public function down(): void
    {
        Schema::dropIfExists('landing_announcements');
    }
};

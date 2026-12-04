<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Which selection steps a scholarship asks for (essay or motivation letter, interview, language test) and an
     * optional material video. The Daftar path only shows the steps a scholarship needs; without an essay or an
     * interview the Kenali diri steps are skipped and the path starts at "Persiapkan Berkasnya". Additive columns
     * with defaults: every existing scholarship keeps every step, as before.
     */
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            if (! Schema::hasColumn('scholarships', 'requires_essay')) {
                $table->boolean('requires_essay')->default(true);
                $table->boolean('requires_interview')->default(true);
                $table->boolean('requires_language_test')->default(true);
                $table->string('video_url', 500)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropColumn(['requires_essay', 'requires_interview', 'requires_language_test', 'video_url']);
        });
    }
};

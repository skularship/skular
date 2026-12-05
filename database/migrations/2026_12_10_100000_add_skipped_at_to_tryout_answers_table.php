<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Lewati dulu" in Try Out objective subtests: a served question the mentee skipped for now (still unanswered,
 * may be opened again until the subtest closes). Additive and nullable.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tryout_answers', function (Blueprint $table): void {
            $table->timestamp('skipped_at')->nullable()->after('served_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tryout_answers', function (Blueprint $table): void {
            $table->dropColumn('skipped_at');
        });
    }
};

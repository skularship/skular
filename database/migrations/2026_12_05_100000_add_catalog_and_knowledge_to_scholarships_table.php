<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Revisi 2026-12-05: funding (Pendanaan) is stored apart from the study destination (`scope`), with a short
     * benefit line for the card, an optional rupiah estimate for "Benefit terbesar", requirement tags for the
     * "Syarat" filter and a cached requirement count for "Syarat paling sedikit". The admin-only knowledge stage
     * (info | learned) and the AI analysis state drive the special steps in `scholarship_steps`.
     *
     * Additive: `scope` stays untouched; legacy funding values in it (Penuh, Parsial, Tunjangan saja) are copied
     * into `funding_type`.
     */
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            if (! Schema::hasColumn('scholarships', 'funding_type')) {
                $table->string('funding_type', 20)->nullable();
                $table->string('funding_summary', 120)->nullable();
                $table->unsignedBigInteger('benefit_value')->nullable();
                $table->json('requirement_tags')->nullable();
                $table->unsignedSmallInteger('requirement_count')->default(0);
                $table->string('knowledge_status', 20)->default('info');
                $table->string('analysis_status', 20)->nullable();
                $table->timestamp('analyzed_at')->nullable();
                $table->timestamp('learned_at')->nullable();
            }
        });

        Schema::create('scholarship_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scholarship_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('kind', 20)->default('lainnya');
            $table->string('title', 160);
            $table->text('body')->nullable();
            $table->text('example')->nullable();
            $table->string('timing', 120)->nullable();
            $table->string('source', 10)->default('team');
            $table->timestamps();

            $table->index(['scholarship_id', 'position']);
        });

        foreach (['Penuh' => 'penuh', 'Parsial' => 'parsial', 'Tunjangan saja' => 'tunjangan'] as $legacy => $funding) {
            DB::table('scholarships')->where('scope', $legacy)->whereNull('funding_type')->update(['funding_type' => $funding]);
        }

        DB::table('scholarships')->update([
            'requirement_count' => DB::raw('(case when sktm_require then 1 else 0 end) + (case when minimum_value is null then 0 else 1 end) + (case when maximum_age is null then 0 else 1 end)'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scholarship_steps');

        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropColumn([
                'funding_type', 'funding_summary', 'benefit_value', 'requirement_tags', 'requirement_count',
                'knowledge_status', 'analysis_status', 'analyzed_at', 'learned_at',
            ]);
        });
    }
};

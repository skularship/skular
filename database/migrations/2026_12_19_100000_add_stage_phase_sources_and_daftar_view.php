<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Langkah sesuai tahapan asli + sumber data + dua tampilan Daftar (keputusan Farhan 2026-12-08). Additive only:
 * - scholarship_steps: whether a stage happens after the mentee submits (tes/wawancara/LGD after the announcement),
 *   and where it was read (source url + quote), so every stage can point to its source.
 * - scholarships: the source of each eligibility/schedule value the AI filled, and the one-time deep research
 *   (riset massal: one maximal run per scholarship, not every night).
 * - users / page_views: the Daftar view the mentee picked (jalan | simpel) and the view each Daftar visit used.
 * - checklist_items: where the mentee keeps a ticked berkas (sendiri | skular), the choice offered on every tick.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('scholarship_steps', function (Blueprint $table): void {
            $table->boolean('after_submit')->nullable()->after('timing');
            $table->string('source_url', 2048)->nullable()->after('after_submit');
            $table->text('source_quote')->nullable()->after('source_url');
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            $table->json('research_field_sources')->nullable()->after('research_stages');
            $table->timestamp('deep_researched_at')->nullable()->after('researched_at');
            $table->unsignedTinyInteger('deep_research_attempts')->default(0)->after('deep_researched_at');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('daftar_view', 10)->nullable()->after('ui_density');
            $table->unsignedSmallInteger('daftar_view_switches')->default(0)->after('daftar_view');
        });

        Schema::table('page_views', function (Blueprint $table): void {
            $table->string('variant', 20)->nullable()->after('route_name');
        });

        Schema::table('checklist_items', function (Blueprint $table): void {
            $table->string('kept_in', 10)->nullable()->after('vault_document_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checklist_items', function (Blueprint $table): void {
            $table->dropColumn('kept_in');
        });

        Schema::table('page_views', function (Blueprint $table): void {
            $table->dropColumn('variant');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['daftar_view', 'daftar_view_switches']);
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn(['research_field_sources', 'deep_researched_at', 'deep_research_attempts']);
        });

        Schema::table('scholarship_steps', function (Blueprint $table): void {
            $table->dropColumn(['after_submit', 'source_url', 'source_quote']);
        });
    }
};

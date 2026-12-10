<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permintaan Farhan 2026-12-09 ("tampilkan exact besaran pendanaan / total benefit; kalau tidak pasti pakai
 * range/around; kalau tidak ada data cukup fully funded/parsial"): the funding amount gets an upper bound, a precision,
 * the period it covers, the year the figure is from, an itemised breakdown with a source per item, and who wrote it
 * (admin = the AI research never replaces it). Additive and nullable.
 */
return new class extends Migration
{
    /**
     * Add the columns.
     */
    public function up(): void
    {
        if (Schema::hasColumn('scholarships', 'funding_breakdown')) {
            return;
        }

        Schema::table('scholarships', function (Blueprint $table): void {
            // benefit_value is the lower (or exact) total in rupiah; this is the upper bound of a range.
            $table->unsignedBigInteger('benefit_value_max')->nullable();
            // exact | around (null = unknown: the card shows the funding type only).
            $table->string('funding_precision', 12)->nullable();
            // What the total covers, e.g. "selama 1 tahun", "per tahun", "4 semester".
            $table->string('funding_basis', 80)->nullable();
            // The year the figures were published for (an older year is shown as such).
            $table->unsignedSmallInteger('funding_year')->nullable();
            // list<{label, amount, amount_max, unit, currency, note, source_url, confirmations, origin}>
            $table->json('funding_breakdown')->nullable();
            // ai | admin
            $table->string('funding_source', 12)->nullable();
        });
    }

    /**
     * Drop the columns.
     */
    public function down(): void
    {
        Schema::table('scholarships', fn (Blueprint $table) => $table->dropColumn([
            'benefit_value_max', 'funding_precision', 'funding_basis', 'funding_year', 'funding_breakdown', 'funding_source',
        ]));
    }
};

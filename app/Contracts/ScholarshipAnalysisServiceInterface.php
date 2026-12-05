<?php

namespace App\Contracts;

use App\Models\Scholarship;

/**
 * AI study of a "Hanya informasi" scholarship: proposes its special selection steps ("Tahapan khusus") the first
 * time a mentee picks it, saved straight to the database and checked later by the product team.
 */
interface ScholarshipAnalysisServiceInterface
{
    /**
     * Whether the scholarship is waiting for (or due to get) its AI analysis, so Daftar shows the waiting state.
     */
    public function isPending(Scholarship $scholarship): bool;

    /**
     * Run the analysis once (cache lock per scholarship) and store the steps. Never touches a "Sudah dipelajari"
     * scholarship or one that already has steps.
     *
     * @return bool True when the scholarship has special steps afterwards.
     */
    public function analyze(Scholarship $scholarship): bool;

    /**
     * Rebuild the AI steps of a "Hanya informasi" scholarship from the selection stages its research just found
     * (revisi 2026-12-05 malam). Steps the team wrote are never touched: nothing happens when any step is not from
     * the AI, when the scholarship is "Sudah dipelajari", or when the research found no stages.
     *
     * @return bool True when the steps were (re)built from the research.
     */
    public function syncFromResearch(Scholarship $scholarship): bool;
}

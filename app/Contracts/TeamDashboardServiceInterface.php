<?php

namespace App\Contracts;

/**
 * Numbers for the per-role admin dashboards (P2 2026-12-08, objektif 6): the technical view (Rafi: AI failures) and the
 * content view (Aqilah: QC queue of AI-written scholarship data and open mentee reports). Aggregates only.
 */
interface TeamDashboardServiceInterface
{
    /**
     * AI calls that failed in the last hours, per feature, with the total tried where it is known.
     *
     * @param  int  $hours  Window size.
     * @return array{live_mentor_failed: int, live_mentor_total: int, tryout_failed: int, research_failed: int, research_processing_stuck: int}
     */
    public function aiFailures(int $hours = 24): array;

    /**
     * The content QC queue: AI-written stages and berkas not checked by the team yet, open info reports, and the most
     * chosen scholarships that still have unchecked data (check those first).
     *
     * @param  int  $limit  How many popular scholarships to list.
     * @return array{steps_unverified: int, documents_unverified: int, reports_open: int, popular: list<array{id: int, name: string, chosen: int, steps_unverified: int, documents_unverified: int}>}
     */
    public function qcQueue(int $limit = 5): array;
}

<?php

namespace App\Contracts;

use App\Models\Scholarship;

/**
 * Finds scholarship rows that repeat another one and marks them (keputusan Farhan 2026-12-08: "beasiswa double").
 */
interface ScholarshipDuplicateServiceInterface
{
    /**
     * Mark every duplicate group: the row that stays keeps duplicate_of_id null, the others point to it. Only active and
     * closed rows take part; marks that no longer hold are cleared. Rows are never deleted, and a row the team marked
     * "Bukan duplikat" (not_duplicate) stays out of every group unless $force.
     *
     * @return array{groups: int, marked: int} How many groups were found and how many rows were newly marked.
     */
    public function markAll(bool $force = false): array;

    /**
     * The row that would stay for this scholarship, or null when it repeats nothing.
     */
    public function canonicalFor(Scholarship $scholarship): ?Scholarship;

    /**
     * The duplicate key of a scholarship name: lowercase, without "beasiswa"/"scholarship", years and punctuation.
     */
    public function nameKey(string $name): string;

    /**
     * The duplicate key of an official link: host without www plus path, without scheme, query and trailing slash.
     */
    public function linkKey(?string $url): ?string;
}

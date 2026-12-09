<?php

namespace App\Contracts;

use App\Models\Scholarship;
use Illuminate\Support\Collection;

/**
 * Scholarship facts the Skular team checked by hand (revisi 2026-12-09, `database/data/scholarships/curated.json`):
 * berkas, selection stages, benefits and limits that replace what the AI research wrote, locked so only an admin
 * changes them again.
 */
interface CuratedScholarshipServiceInterface
{
    /**
     * Every curated entry from the data file, optionally only the given slugs.
     *
     * @param  list<string>  $only  Slugs to keep; empty = all.
     * @return list<array<string, mixed>>
     */
    public function entries(array $only = []): array;

    /**
     * Scholarships whose name holds every `match` fragment and whose level equals the entry's level.
     *
     * @param  array<string, mixed>  $entry
     * @return Collection<int, Scholarship>
     */
    public function candidates(array $entry): Collection;

    /**
     * Write the entry onto the scholarship and lock it: research status `admin`, "Sudah dipelajari", the stages as
     * team steps (AI steps are replaced, steps the team wrote are kept). Mentee checklists stay as they are.
     *
     * @param  array<string, mixed>  $entry
     * @return array{steps: bool} Whether the special steps were written.
     */
    public function apply(Scholarship $scholarship, array $entry): array;
}

<?php

namespace App\Contracts;

use App\Models\Scholarship;
use Illuminate\Support\Collection;

/**
 * Scholarship facts the Skular team checked by hand (revisi 2026-12-09, `database/data/scholarships/curated.json`):
 * berkas, selection stages, funding amounts with their sources, and eligibility limits, written as verified team data
 * so the AI research never replaces them (verifikasi bertahap, aturan 18).
 */
interface CuratedScholarshipServiceInterface
{
    /**
     * Label of the source row every curated scholarship carries; also marks data this service wrote.
     */
    public const SOURCE_LABEL = 'Dicek manual tim Skular';

    /**
     * Every curated entry from the data file, optionally only the given slugs.
     *
     * @param  list<string>  $only  Slugs to keep; empty = all.
     * @return list<array<string, mixed>>
     */
    public function entries(array $only = []): array;

    /**
     * Scholarships whose name equals one of the entry's `names` (case and spacing ignored) and whose level is one of
     * its `levels`. Duplicate rows (`duplicate_of_id`) are included, so a hidden copy carries the same facts.
     *
     * @param  array<string, mixed>  $entry
     * @return Collection<int, Scholarship>
     */
    public function candidates(array $entry): Collection;

    /**
     * Write the entry onto the scholarship: documents verified, stages as verified team steps (AI steps are replaced,
     * steps the team wrote in the admin are kept), funding and eligibility marked as checked by the team, research
     * status `admin`, "Sudah dipelajari". A checklist the team wrote in the admin is only replaced with $force.
     * Mentee checklists and applications are never touched. A scholarship an admin rated (rating kualitas data) is
     * skipped entirely: a high rating locks it, a low rating hands it to the AI research.
     *
     * @param  array<string, mixed>  $entry
     * @return array{steps: bool, documents: bool, locked: bool} Whether the special steps and the berkas were written, and whether an admin rating kept the row as it is.
     */
    public function apply(Scholarship $scholarship, array $entry, bool $force = false): array;
}

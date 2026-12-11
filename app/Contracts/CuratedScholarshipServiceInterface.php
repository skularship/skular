<?php

namespace App\Contracts;

use App\Enums\EducationLevel;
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
     * Scholarships whose name equals one of the entry's `names` or `exact_names` (case and spacing ignored; exact names
     * are short aliases such as "KIP-K" that plan() never compares by meaning) and whose level is one of
     * its `levels`. Duplicate rows (`duplicate_of_id`) are included, so a hidden copy carries the same facts.
     *
     * @param  array<string, mixed>  $entry
     * @return Collection<int, Scholarship>
     */
    public function candidates(array $entry): Collection;

    /**
     * Where an entry lands on each of its levels when new programmes may be added (gelombang 2, keputusan Farhan
     * 2026-12-10 "jangan menambah beasiswa yang sudah ada"). Rows on the level and its sibling (SMA/SMK, D3/D4) are
     * compared: an exact name or a name that means the same programme (same words once "Beasiswa", years, levels and
     * degree words are dropped) or the same official page becomes `update`; a name sharing the programme's words
     * (one contains the other, e.g. "Beasiswa LPDP Afirmasi" for "Beasiswa LPDP", or a name that differs only by a
     * type word such as kuliah, luar/dalam negeri, reguler, pemerintah, Indonesia, award) becomes `similar` and
     * nothing is written or created, so a doubled card never appears and another programme's row ("KIP" for
     * "KIP Kuliah") is never overwritten; only a level with neither becomes `create`. Rows whose name holds one of
     * the entry's `distinct` phrases (known other programmes) are never called similar and never matched by page; rows
     * holding one of its `related` phrases (an overlapping scheme or an old name, e.g. "Bidikmisi" for KIP Kuliah) are
     * always similar. An entry marked `only_levels` (the programme exists only on its levels and those of entries
     * naming the same programme) is also not created while a row of it is filed on another level; it is reported as
     * `similar` with that row.
     *
     * @param  array<string, mixed>  $entry
     * @return list<array{level: EducationLevel, action: string, rows: Collection<int, Scholarship>, equivalent: list<int>}> action update|similar|create; equivalent = ids matched by meaning or page, not by the exact name.
     */
    public function plan(array $entry): array;

    /**
     * Create the scholarship row of an entry on a level the plan left empty: active, "Hanya informasi" until apply()
     * writes the curated stages, named after `create.name` (or the first name), with the official link, institution
     * and selection flags of the entry (flags off unless the entry sets them, so no step appears from a default).
     *
     * @param  array<string, mixed>  $entry
     */
    public function create(array $entry, EducationLevel $level): Scholarship;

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

    /**
     * The Tugas 2 queue (keputusan Farhan 2026-12-10, "beasiswa lama di luar kurasi perlu disusun dari sumber resmi"):
     * every scholarship row that is not a hidden duplicate, most chosen first, with how the curated data covers it.
     * `curated` = an entry writes it (same name, alias, meaning or official page), `similar` = an entry only resembles
     * it so the installer left it for a person (add the row's name to the entry, or mark it `distinct`), null = no
     * entry covers it yet and it needs Tugas 2. Read only.
     *
     * @return list<array{id: int, name: string, level: string, status: string, chosen: int, quality: int|null, quality_source: string|null, link: string|null, coverage: string|null, slugs: list<string>}>
     */
    public function reviewQueue(): array;
}

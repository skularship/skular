<?php

namespace App\Contracts;

/**
 * Admin insight on mentees (revisi 2026-12-09): how far mentees got on the Daftar path of each scholarship, and who
 * the mentees are (profiling spread and the most common persona). Numbers only, never names or contact details.
 */
interface MenteeInsightsServiceInterface
{
    /**
     * Per scholarship, how many of the mentees who picked it finished each step of its Daftar path.
     *
     * @return array{steps: list<array{key: string, title: string}>, total: array{mentees: int, picks: int, cells: array<string, array{done: int, of: int}>, stuck: array<string, int>}, rows: list<array{id: int, name: string, level: string, picks: int, all_done: int, cells: array<string, array{done: int, of: int}>, stuck: string|null, stuck_count: int}>}
     */
    public function stepCompletion(): array;

    /**
     * Profiling spread of mentees (no admins) and the most common personas.
     *
     * @return array{mentees: int, profiled: int, profiled_pct: int, typical: list<array{label: string, value: string, pct: int}>, personas: list<array{label: string, count: int, pct: int, buyers_pct: int}>, groups: list<array{key: string, title: string, rows: list<array{label: string, count: int, pct: int}>}>}
     */
    public function profiles(): array;
}

<?php

namespace App\Contracts;

use App\Models\Scholarship;

/**
 * Kesehatan data beasiswa (data beasiswa 2026-12-08): how complete each scholarship is (official link, berkas,
 * stages, eligibility limits, schedule, benefit) and how complete the whole open database is, for the admin and the
 * nightly AI research.
 */
interface ScholarshipDataHealthServiceInterface
{
    /**
     * The checks, as key => admin label.
     *
     * @var array<string, string>
     */
    public const CHECKS = [
        'link' => 'Link resmi',
        'berkas' => 'Checklist berkas',
        'tahapan' => 'Tahapan seleksi',
        'kelayakan' => 'Syarat kelayakan',
        'jadwal' => 'Jadwal',
        'benefit' => 'Benefit',
        'tim' => 'Dicek tim',
    ];

    /**
     * Labels of the checks this scholarship still misses ("Dicek tim" included).
     *
     * @return list<string>
     */
    public function missing(Scholarship $scholarship): array;

    /**
     * Share (0-100) of the checks this scholarship passes.
     */
    public function percent(Scholarship $scholarship): int;

    /**
     * Over every Active scholarship: how many there are and, per check, how many pass it.
     *
     * @return array{total: int, checks: array<string, array{label: string, filled: int, percent: int}>, complete: int}
     */
    public function summary(): array;
}

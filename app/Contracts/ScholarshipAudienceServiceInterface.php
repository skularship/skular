<?php

namespace App\Contracts;

/**
 * Puts the audience columns (scope, destination countries, provinces, campuses) of
 * `database/data/scholarships/audience.json` onto scholarships outside curated.json (revisi 2026-12-11, permintaan
 * Farhan "cek seluruh database beasiswa terhadap kolom/filter terbaru"). Only empty columns are filled; a row an
 * admin rated is never touched.
 */
interface ScholarshipAudienceServiceInterface
{
    /**
     * Match every entry by exact name and fill its empty audience columns.
     *
     * @param  bool  $write  False only reports what would change.
     * @return array{changed: list<array{id: int, name: string, level: string, columns: list<string>}>, missing: list<string>}
     */
    public function apply(bool $write): array;
}

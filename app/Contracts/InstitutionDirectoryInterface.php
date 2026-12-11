<?php

namespace App\Contracts;

/**
 * Lists of universities per country for the profiling place step (revisi 2026-12-11, permintaan Farhan "SMA/SMP/
 * Universitas tujuan langsung menyesuaikan ada list apa saja"). Read from `database/data/institutions/*.json`;
 * a mentee can always type a name that is not on the list.
 */
interface InstitutionDirectoryInterface
{
    /**
     * Universities of a country whose name or short name contains the query, best match first.
     *
     * @param  string  $country  Indonesian country name ("Indonesia" or one of config('regions.countries')).
     * @return list<array{name: string, short: string|null, ownership: string|null}>
     */
    public function search(string $country, string $query, int $limit = 8): array;

    /**
     * The listed university with exactly this name or short name (case and spaces ignored), or null.
     *
     * @return array{name: string, short: string|null, ownership: string|null}|null
     */
    public function find(string $country, string $name): ?array;

    /**
     * Whether the directory holds universities for this country.
     */
    public function hasList(string $country): bool;
}

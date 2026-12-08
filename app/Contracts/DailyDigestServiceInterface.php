<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

/**
 * The daily digest (objektif 3 "iterasi harian", keputusan Farhan 2026-12-08 "Admin + agent malam"): the five things
 * to fix first today, ranked by rules from explicit feedback (langkah Bingung, tiket Tanya / lapor terbukti, aduan
 * info beasiswa) and behaviour (langkah macet, AI gagal). No AI call, no mentee identity: titles come from step
 * names, counts, and the already redacted ticket summary. Shown at the top of the admin dashboard and read by the
 * nightly repair agent (/agent/support/digest).
 */
interface DailyDigestServiceInterface
{
    /**
     * How many items a digest keeps.
     */
    public const LIMIT = 5;

    /**
     * Build the digest for a WIB day and store it (one row per day, rebuilt on a rerun).
     *
     * @param  CarbonInterface  $date  The WIB day.
     * @return list<array{kind: string, view: string, title: string, detail: string, count: int, score: int, target: string|null}>
     */
    public function build(CarbonInterface $date): array;

    /**
     * Today's digest (WIB): the stored one, or built now when the nightly run has not happened yet.
     *
     * @return array{date: string, items: list<array{kind: string, view: string, title: string, detail: string, count: int, score: int, target: string|null}>}
     */
    public function today(): array;
}

<?php

namespace App\Contracts;

/**
 * Profiling insight for the admin dashboard (keputusan Farhan 2026-12-09: "saya mau lihat bentuk user paling sering
 * seperti apa"): how the profiled mentees spread over every profiling answer, and the most common mentee shapes.
 * Aggregates only, no names or ids.
 */
interface ProfileInsightServiceInterface
{
    /**
     * Distribution of profiling answers over mentees who finished profiling, plus the most common "persona"
     * (jenjang + rumpun + jenis kampus). Cached a few minutes.
     *
     * @return array{total: int, profiled: int, persona: array<int, array{label: string, count: int, percent: int}>, groups: array<int, array{key: string, title: string, answered: int, rows: array<int, array{label: string, count: int, percent: int}>}>}
     */
    public function summary(): array;
}

<?php

namespace App\Contracts;

use App\Models\Scholarship;
use App\Models\User;

/**
 * Sinyal komunitas (P5 2026-12-08, objektif 7 "moat data"): anonymous aggregates about one scholarship from other Skular
 * mentees (how many prepare it, how many share the viewer's study field, how many passed a reported stage). A number is
 * only shown when at least config('community.min_count') mentees make it up, so nobody can be singled out.
 */
interface CommunitySignalServiceInterface
{
    /**
     * Signals for one scholarship; every part is null/empty when too few mentees make it up.
     *
     * @param  Scholarship  $scholarship  The scholarship.
     * @param  User|null  $viewer  The mentee looking (left out of the counts), null for guests.
     * @param  bool|null  $viewer_chose  Whether the viewer chose this scholarship, when the caller already knows (null = look it up).
     * @param  bool  $with_stages  Also read the reported stage results (the scholarship page; Daftar only needs the counts).
     * @return array{preparing: int|null, same_field: array{count: int, label: string}|null, submitted: int|null, stages: list<array{stage: string, reported: int, passed: int}>}
     */
    public function forScholarship(Scholarship $scholarship, ?User $viewer = null, ?bool $viewer_chose = null, bool $with_stages = true): array;
}

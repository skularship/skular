<?php

namespace App\Contracts;

use App\Models\User;

/**
 * Learning videos and classes shown inside the Daftar steps (keputusan Farhan 2026-12-09).
 */
interface StepVideoServiceInterface
{
    /**
     * Active videos of one step for a mentee, grouped by class, in order. Pro videos carry no player URL for non-Pro.
     *
     * @param  string  $step_key  Key of config('journey.path').
     * @return array<int, array{series: string|null, videos: array<int, array{id: int, title: string, description: string|null, embed: string|null, url: string, locked: bool}>}>
     */
    public function forStep(User $user, string $step_key): array;

    /**
     * Title of the "segera tayang" class frame for a step without an active video (revisi 2026-12-10), or null when
     * the step has videos, placeholders are off, or its title is empty / "-".
     *
     * @param  string  $step_key  Key of config('journey.path').
     */
    public function placeholderFor(string $step_key): ?string;
}

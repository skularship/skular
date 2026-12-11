<?php

namespace App\Contracts;

use App\Models\JourneyExperience;
use App\Models\User;

/**
 * Diamond for real effort (revisi 2026-12-06 malam, Farhan: "kasih Diamond saat kita diuntungkan"). A complete,
 * detailed experience story and finished steps pay Diamond once each; a half-done story pays little or nothing.
 * Every reward is credited once per reference and announced to the browser (App\Support\DiamondEarned).
 */
interface EffortRewardServiceInterface
{
    /**
     * Pay for the quality an experience story has reached (good, then great), once per level.
     *
     * @return int Diamond added now.
     */
    public function rewardExperience(User $user, JourneyExperience $experience): int;

    /**
     * Pay a one-time milestone (coins.effort.milestones key), optionally scoped (e.g. an application id).
     *
     * @return int Diamond added now.
     */
    public function rewardMilestone(User $user, string $key, ?string $scope = null): int;

    /**
     * Claim a one-time milestone the mentee already reached but was never paid for (revisi 2026-12-10, Farhan:
     * "profiling 30 Diamond kok ga bisa claim?"). Only keys whose condition the server can check (CLAIMABLE).
     *
     * @return int Diamond added now (0 when not reached or already paid).
     */
    public function claimMilestone(User $user, string $key): int;

    /**
     * The quality level of a story: "great", "good" or "none".
     */
    public function experienceLevel(JourneyExperience $experience): string;

    /**
     * Ways to earn Diamond for the mentee, biggest first, with how many story rewards are left.
     *
     * state: open (still to do), claimable (reached, tap Klaim) or done (already paid, listed last).
     *
     * @return list<array{key: string, title: string, reward: int, note: string|null, url: string|null, action: string|null, state: string}>
     */
    public function ways(?User $user = null): array;
}

<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Daily missions and small XP for browser actions (revisi 2026-12-08). A mission is done when the mentee earned XP
 * today from the sources in config('coins.missions'); claiming gives XP once per day and sometimes a few Diamond,
 * rolled on the server. Browser reports (game round, looking at Pilihanku) are capped here.
 */
interface MissionServiceInterface
{
    /**
     * Today's missions with their state.
     *
     * @return list<array{key: string, title: string, hint: string, xp: int, diamond: int, url: string, done: bool, claimed: bool}>
     */
    public function missions(User $user): array;

    /**
     * Claim a finished mission.
     *
     * @return array{xp: int, diamonds: int, bonus: int} What was added (all zero when it was claimed already).
     *
     * @throws ValidationException When the mission is unknown or not done yet.
     */
    public function claim(User $user, string $key): array;

    /**
     * Record a small action the browser reported (browse | game).
     *
     * @return int XP added (0 when today's cap is reached or the kind is unknown).
     */
    public function record(User $user, string $kind): int;

    /**
     * Every way to earn Diamond that is switched on right now (revisi 2026-12-06), built from what the team set in
     * Pengaturan Situs: missions with a Diamond reward, rare mission Diamond, the all-missions bonus, Arena and fixed
     * reports. Shown in the Live Mentor panel and the wallet.
     *
     * @return list<array{title: string, reward: string}>
     */
    public function diamondWays(): array;

    /**
     * Wallet numbers for the always-visible badge.
     *
     * @return array{diamonds: int, xp: int, level: string, claimable: int}
     */
    public function summary(User $user): array;
}

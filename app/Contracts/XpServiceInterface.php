<?php

namespace App\Contracts;

use App\Models\User;

/**
 * XP, badge and streak for small wins in the Kenali Diri journey.
 */
interface XpServiceInterface
{
    /**
     * Give XP once per source key (saving the same thing twice gives nothing).
     *
     * @param  User  $user  The mentee.
     * @param  string  $source  Idempotency key, e.g. "experience:12:aksi".
     * @param  int  $points  XP to add.
     * @return int Points actually added (0 when already awarded).
     */
    public function award(User $user, string $source, int $points): int;

    /**
     * Get the mentee's total XP.
     *
     * @param  User  $user  The mentee.
     * @return int Total points.
     */
    public function total(User $user): int;

    /**
     * Get the badge name for an XP total (config journey.badges).
     *
     * @param  int  $xp  Total XP.
     * @return string Badge label.
     */
    public function badge(int $xp): string;

    /**
     * Count consecutive days, ending today or yesterday, with at least one XP event.
     *
     * @param  User  $user  The mentee.
     * @return int Streak in days.
     */
    public function streak(User $user): int;
}

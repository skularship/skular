<?php

namespace App\Support;

/**
 * Remembers, for the current request, Diamond earned from effort (EffortRewardService). A Livewire hook
 * (AppServiceProvider::bootDiamondShortfall()) turns it into a small win and refreshes the wallet badge.
 */
class DiamondEarned
{
    /** Diamond earned in this request. */
    private static int $amount = 0;

    /**
     * Note Diamond earned.
     */
    public static function record(int $amount): void
    {
        self::$amount += max(0, $amount);
    }

    /**
     * Take the recorded amount (and forget it).
     */
    public static function pull(): int
    {
        $amount = self::$amount;
        self::$amount = 0;

        return $amount;
    }
}

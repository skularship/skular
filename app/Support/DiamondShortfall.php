<?php

namespace App\Support;

/**
 * Remembers, for the current request, that a Diamond payment failed for lack of balance (revisi 2026-12-06).
 * CoinService records it; a Livewire hook (AppServiceProvider::bootDiamondShortfall()) turns it into the browser
 * event "diamond-short", which opens the top-up sheet on whatever page the mentee is on.
 */
class DiamondShortfall
{
    /** The price that could not be paid, or null. */
    private static ?int $need = null;

    /**
     * Note a failed payment of this many Diamond.
     */
    public static function record(int $need): void
    {
        self::$need = max(self::$need ?? 0, $need);
    }

    /**
     * Take the recorded price (and forget it).
     *
     * @return int|null The Diamond price that could not be paid.
     */
    public static function pull(): ?int
    {
        $need = self::$need;
        self::$need = null;

        return $need;
    }
}

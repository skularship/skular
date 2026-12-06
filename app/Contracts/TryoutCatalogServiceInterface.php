<?php

namespace App\Contracts;

use App\Models\Tryout;
use App\Models\TryoutAttempt;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Lists the Try Outs a mentee sees and decides whether a new attempt may start.
 */
interface TryoutCatalogServiceInterface
{
    /**
     * Published Try Outs with their sections, in admin order.
     *
     * @return Collection<int, Tryout>
     */
    public function published(User $user): Collection;

    /**
     * Whether the mentee may start a new attempt of the Try Out.
     */
    public function canStart(User $user, Tryout $tryout): bool;

    /**
     * Why a new attempt may not start, or null when it may.
     */
    public function blockedReason(User $user, Tryout $tryout): ?string;

    /**
     * Diamond price of one extra attempt of a package (config coins.retake.tryout; 0 = off).
     */
    public function retakeCost(): int;

    /**
     * Diamond this mentee pays for Ulangi Sesi: coins.retake.tryout with Pro, coins.retake.tryout_non_pro without
     * (revisi 2026-12-06 malam, Farhan: 65 / 296). 0 when Ulangi Sesi is switched off.
     */
    public function retakePriceFor(User $user): int;

    /**
     * Whether the mentee used up the attempt limit and may buy one more attempt with Diamond.
     */
    public function canBuyRetake(User $user, Tryout $tryout): bool;

    /**
     * Spend Diamond for one more attempt of this package.
     *
     * @return int The Diamond balance after the purchase.
     *
     * @throws ValidationException When the attempt is not blocked or the balance is too low.
     */
    public function buyRetake(User $user, Tryout $tryout): int;

    /**
     * The attempt the mentee is still working on, or null.
     */
    public function activeAttempt(User $user, Tryout $tryout): ?TryoutAttempt;

    /**
     * Diamond "Ulangi Sesi" costs this mentee for this package right now (0 = free, e.g. Pro or attempts left).
     * An attempt in progress counts as used: restarting sets it aside.
     */
    public function restartCost(User $user, Tryout $tryout): int;

    /**
     * The most recent completed attempt, or null.
     */
    public function latestCompletedAttempt(User $user, Tryout $tryout): ?TryoutAttempt;
}

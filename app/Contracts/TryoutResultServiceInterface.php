<?php

namespace App\Contracts;

use App\Data\TryoutResultData;
use App\Data\TryoutReviewItemData;
use App\Exceptions\TryoutReviewLockedException;
use App\Models\Tryout;
use App\Models\TryoutAttempt;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Builds the free result of an attempt and the Pro review (key + explanation).
 */
interface TryoutResultServiceInterface
{
    /**
     * The free result: bands, raw scores, final levels and W/S criteria.
     */
    public function result(TryoutAttempt $attempt, User $viewer): TryoutResultData;

    /**
     * Whether the mentee may see Try Out results (score, band, criteria): Pro only while premium is on.
     */
    public function canSeeResult(User $user, ?TryoutAttempt $attempt = null): bool;

    /**
     * Diamond price for a non-Pro mentee to open the result and review of one attempt (revisi 2026-12-06).
     *
     * @param  User  $user  The mentee.
     */
    public function unlockCost(User $user): int;

    /**
     * Whether the mentee opened this attempt's result and review with Diamond.
     *
     * @param  User  $user  The mentee.
     * @param  TryoutAttempt  $attempt  Their attempt.
     */
    public function hasUnlocked(User $user, TryoutAttempt $attempt): bool;

    /**
     * Open one attempt's result and review with Diamond (once per attempt, ledger reference tryout_review:{id}).
     *
     * @param  User  $user  The mentee (owner of the attempt).
     * @param  TryoutAttempt  $attempt  Their finished attempt.
     *
     * @throws ValidationException When the balance is too low or the attempt is not theirs.
     */
    public function unlock(User $user, TryoutAttempt $attempt): void;

    /**
     * Study mode (Pro): every published question of a Try Out with key, explanation and source, without taking it.
     *
     * @return Collection<int, TryoutReviewItemData>
     *
     * @throws TryoutReviewLockedException When the mentee is not on Pro.
     */
    public function study(User $user, Tryout $tryout): Collection;

    /**
     * Every answered Listening/Reading question with key and explanation (Pro only).
     *
     * @return Collection<int, TryoutReviewItemData>
     *
     * @throws TryoutReviewLockedException When the mentee is not on Pro.
     */
    public function review(User $user, TryoutAttempt $attempt): Collection;
}

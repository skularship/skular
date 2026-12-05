<?php

namespace App\Contracts;

use App\Data\TryoutResultData;
use App\Data\TryoutReviewItemData;
use App\Exceptions\TryoutReviewLockedException;
use App\Models\Tryout;
use App\Models\TryoutAttempt;
use App\Models\User;
use Illuminate\Support\Collection;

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
    public function canSeeResult(User $user): bool;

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

<?php

namespace App\Services;

use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\MatchFeedbackServiceInterface;
use App\Models\MatchFeedback;
use App\Models\User;
use InvalidArgumentException;

/**
 * Stores "Seberapa cocok sama dirimu?" ratings in match_feedbacks: one row per mentee per place and scholarship.
 */
class MatchFeedbackService implements MatchFeedbackServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function rate(User $user, string $context, int $rating, ?int $scholarship_id = null): void
    {
        if (! in_array($context, self::CONTEXTS, true) || $rating < 1 || $rating > 5) {
            throw new InvalidArgumentException('Unknown match feedback.');
        }

        $scholarship_id = $context === 'beasiswa' ? $scholarship_id : null;

        MatchFeedback::query()->updateOrCreate(
            ['user_id' => $user->id, 'context' => $context, 'scholarship_id' => $scholarship_id],
            ['rating' => $rating],
        );

        // Keputusan Farhan 2026-12-09: every feedback about our AI earns 1 Diamond, once per rated place (changing the
        // rating later does not pay again; the ledger reference is unique).
        app(EffortRewardServiceInterface::class)->rewardMilestone($user, 'match_feedback', $context.':'.($scholarship_id ?? 0));
    }

    /**
     * {@inheritDoc}
     */
    public function ratingFor(User $user, string $context, ?int $scholarship_id = null): ?int
    {
        $rating = MatchFeedback::query()
            ->where('user_id', $user->id)
            ->where('context', $context)
            ->where('scholarship_id', $context === 'beasiswa' ? $scholarship_id : null)
            ->value('rating');

        return $rating === null ? null : (int) $rating;
    }
}

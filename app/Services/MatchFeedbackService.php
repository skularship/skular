<?php

namespace App\Services;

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

        MatchFeedback::query()->updateOrCreate(
            ['user_id' => $user->id, 'context' => $context, 'scholarship_id' => $context === 'beasiswa' ? $scholarship_id : null],
            ['rating' => $rating],
        );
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

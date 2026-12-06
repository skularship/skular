<?php

namespace App\Contracts;

use App\Models\User;

/**
 * "Seberapa cocok sama dirimu?" (revisi 2026-12-06): stores how well the scholarship matching fits the mentee, after
 * profiling/matching (recommendations) and after a match check on one scholarship.
 */
interface MatchFeedbackServiceInterface
{
    /**
     * Places the question shows up.
     */
    public const CONTEXTS = ['rekomendasi', 'beasiswa'];

    /**
     * Save the mentee's rating; a new rating for the same place replaces the old one.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  string  $context  One of CONTEXTS.
     * @param  int  $rating  1-5.
     * @param  int|null  $scholarship_id  The scholarship rated (context beasiswa).
     *
     * @throws \InvalidArgumentException When the context or rating is not allowed.
     */
    public function rate(User $user, string $context, int $rating, ?int $scholarship_id = null): void;

    /**
     * The mentee's current rating for a place, or null.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  string  $context  One of CONTEXTS.
     * @param  int|null  $scholarship_id  The scholarship (context beasiswa).
     */
    public function ratingFor(User $user, string $context, ?int $scholarship_id = null): ?int;
}

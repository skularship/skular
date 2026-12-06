<?php

namespace App\Contracts;

use App\Models\User;

/**
 * Answers what a mentee may use on the Gratis or Pro plan. The only place that reads config/plans.php.
 */
interface EntitlementServiceInterface
{
    /**
     * Whether the paid features exist at all (the PREMIUM_ENABLED switch).
     */
    public function premiumEnabled(): bool;

    /**
     * Whether the mentee has an active Pro plan.
     */
    public function isPro(User $user): bool;

    /**
     * Whether the mentee's active Pro is Pro Terbatas (free from the team): every Pro feature, non-Pro Diamond price.
     */
    public function isLimitedPro(User $user): bool;

    /**
     * Diamond price of something for this mentee (revisi 2026-12-06 malam, Farhan): every configured Diamond price is
     * the Pro price; a non-Pro mentee may still buy "ketengan" at config('coins.non_pro_multiplier') times it
     * (default 2x, e.g. Rapikan AI 3 for Pro, 6 without Pro), rounded up.
     *
     * @param  User|null  $user  The mentee (null = the non-Pro price).
     * @param  int  $base  Pro price in Diamond.
     */
    public function diamondPrice(?User $user, int $base): int;

    /**
     * Whether the mentee may use a boolean feature ("vault" or "checklist").
     */
    public function can(User $user, string $feature): bool;

    /**
     * How many scholarships get deadline reminders, or null for all of them.
     */
    public function reminderLimit(User $user): ?int;

    /**
     * How many attempts per Try Out the mentee may start, or null for unlimited.
     */
    public function tryoutAttemptLimit(User $user): ?int;

    /**
     * How many scholarships the mentee may keep in "Pilihanku" (Gratis 2, Pro 7). Without paid features every
     * mentee gets the Pro number, so nobody is capped by a plan they cannot buy.
     */
    public function scholarshipLimit(User $user): int;
}

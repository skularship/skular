<?php

namespace App\Services;

use App\Contracts\EntitlementServiceInterface;
use App\Models\User;

/**
 * Reads the plan rules for a mentee. Pro that has ended counts as Gratis.
 */
class EntitlementService implements EntitlementServiceInterface
{
    /**
     * Whether the paid features exist at all (the PREMIUM_ENABLED switch).
     */
    public function premiumEnabled(): bool
    {
        return (bool) config('pricing.enabled');
    }

    /**
     * Whether the mentee has an active Pro plan.
     */
    public function isPro(User $user): bool
    {
        return $this->premiumEnabled() && $user->hasPro();
    }

    /**
     * {@inheritDoc}
     */
    public function isLimitedPro(User $user): bool
    {
        return $this->isPro($user) && $user->proSubscription?->plan === (string) config('plans.pro_limited.plan_code', 'pro_terbatas');
    }

    /**
     * Diamond price of something for this mentee: the configured price is the Pro price, a non-Pro mentee buys
     * "ketengan" at config('coins.non_pro_multiplier') times it.
     *
     * @param  User|null  $user  The mentee (null = the non-Pro price).
     * @param  int  $base  Pro price in Diamond.
     */
    public function diamondPrice(?User $user, int $base): int
    {
        if ($base <= 0) {
            return 0;
        }

        // Pro Terbatas (free Pro from the team) opens every feature but keeps the non-Pro Diamond price.
        if ($user !== null && $this->isPro($user) && ! $this->isLimitedPro($user)) {
            return $base;
        }

        return max(1, (int) ceil($base * max(1, (float) config('coins.non_pro_multiplier', 2))));
    }

    /**
     * Whether the mentee may use a boolean feature ("vault" or "checklist").
     */
    public function can(User $user, string $feature): bool
    {
        return (bool) config('plans.'.$this->plan($user).'.'.$feature, false);
    }

    /**
     * How many scholarships get deadline reminders, or null for all of them.
     */
    public function reminderLimit(User $user): ?int
    {
        $limit = config('plans.'.$this->plan($user).'.reminder_applications');

        return is_int($limit) ? $limit : null;
    }

    /**
     * How many attempts per Try Out the mentee may start, or null for unlimited.
     */
    public function tryoutAttemptLimit(User $user): ?int
    {
        $limit = config('plans.'.$this->plan($user).'.tryout_free_attempts');

        return is_int($limit) ? $limit : null;
    }

    /**
     * {@inheritDoc}
     */
    public function scholarshipLimit(User $user): int
    {
        $plan = $this->premiumEnabled() ? $this->plan($user) : 'pro';

        return max(1, (int) config('plans.'.$plan.'.max_scholarships', 7));
    }

    /**
     * Name of the plan the mentee is on right now.
     */
    private function plan(User $user): string
    {
        return $this->isPro($user) ? 'pro' : 'free';
    }
}

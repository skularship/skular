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
     * Diamond price of something for this mentee: Pro pays config('coins.pro_divisor') times less, rounded up.
     *
     * @param  User|null  $user  The mentee (null = the normal price).
     * @param  int  $base  Normal price in Diamond.
     */
    public function diamondPrice(?User $user, int $base): int
    {
        if ($base <= 0) {
            return 0;
        }

        $divisor = max(1, (float) config('coins.pro_divisor', 2));

        return $user !== null && $this->isPro($user) ? max(1, (int) ceil($base / $divisor)) : $base;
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

<?php

namespace App\Services;

use App\Contracts\AdminGrantServiceInterface;
use App\Contracts\CoinServiceInterface;
use App\Enums\AdminRole;
use App\Models\AdminGrant;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Manual Pro and Diamond grants by Super Admin and Co-Admin (revisi 2026-12-06), each one logged in admin_grants.
 * Pro changes lock the subscription row; Diamond goes through CoinService with the reference admin_gift:{batch} so
 * every mentee is paid at most once per send.
 */
class AdminGrantService implements AdminGrantServiceInterface
{
    /**
     * Ledger reason of Diamond sent by an admin.
     */
    public const LEDGER_REASON = 'admin_gift';

    /**
     * Plan code stored on a subscription given by hand.
     */
    public const MANUAL_PLAN = 'manual';

    public function __construct(private readonly CoinServiceInterface $coins) {}

    /**
     * Whether this admin may grant Pro or Diamond.
     */
    public function canGrant(User $admin): bool
    {
        return $admin->hasAnyRole([AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value]);
    }

    /**
     * Turn Pro on, or extend it, by the given number of days (continues from the current end date when still active).
     *
     * @param  User  $admin  Admin doing it.
     * @param  User  $user  Mentee receiving Pro.
     * @param  int  $days  Days of Pro to add (1-3650).
     * @param  string  $reason  Why (kept in the audit log).
     * @param  string|null  $batch  Shared id when part of a bulk grant.
     *
     * @throws ValidationException When the admin may not grant, or the input is invalid.
     */
    public function grantPro(User $admin, User $user, int $days, string $reason, ?string $batch = null): Subscription
    {
        $reason = $this->guard($admin, $reason);

        if ($days < 1 || $days > 3650) {
            throw ValidationException::withMessages(['days' => __('Isi 1 sampai 3.650 hari.')]);
        }

        return DB::transaction(function () use ($admin, $user, $days, $reason, $batch): Subscription {
            $subscription = Subscription::query()->where('user_id', $user->id)->lockForUpdate()->first()
                ?? new Subscription(['user_id' => $user->id, 'plan' => self::MANUAL_PLAN]);
            $now = CarbonImmutable::now();
            $before = $subscription->exists ? CarbonImmutable::instance($subscription->active_until) : null;
            $base = $before !== null && $before->greaterThan($now) ? $before : $now;

            // A paid plan code stays when Pro is only extended; a fresh or expired subscription becomes "manual".
            if ($before === null || $before->lessThanOrEqualTo($now)) {
                $subscription->plan = self::MANUAL_PLAN;
            }

            $subscription->active_until = $base->addDays($days);
            $subscription->save();
            $user->unsetRelation('proSubscription');

            $this->log($admin, $user, AdminGrant::TYPE_PRO_GRANT, $days, $reason, $batch, $before, $subscription->active_until);

            return $subscription;
        });
    }

    /**
     * Switch Pro off now. The subscription row and the mentee's data stay; buying again continues from today.
     *
     * @param  User  $admin  Admin doing it.
     * @param  User  $user  Mentee losing Pro.
     * @param  string  $reason  Why (kept in the audit log).
     * @return bool Whether Pro was active and is now off.
     *
     * @throws ValidationException When the admin may not grant, or the reason is missing.
     */
    public function revokePro(User $admin, User $user, string $reason): bool
    {
        $reason = $this->guard($admin, $reason);

        return DB::transaction(function () use ($admin, $user, $reason): bool {
            $subscription = Subscription::query()->where('user_id', $user->id)->lockForUpdate()->first();
            $now = CarbonImmutable::now();

            if ($subscription === null || ! $subscription->active_until->isFuture()) {
                return false;
            }

            $before = CarbonImmutable::instance($subscription->active_until);
            $subscription->active_until = $now;
            $subscription->save();
            $user->unsetRelation('proSubscription');

            $this->log($admin, $user, AdminGrant::TYPE_PRO_REVOKE, null, $reason, null, $before, $now);

            return true;
        });
    }

    /**
     * Send the same amount of Diamond to each mentee, once per mentee per send.
     *
     * @param  User  $admin  Admin doing it.
     * @param  iterable<User>  $users  Mentees receiving Diamond.
     * @param  int  $amount  Diamond per mentee (1-config coins.admin_gift.max_per_user).
     * @param  string  $reason  Why (kept in the audit log).
     * @return int How many mentees received Diamond.
     *
     * @throws ValidationException When the admin may not grant, or the input is invalid.
     */
    public function sendDiamond(User $admin, iterable $users, int $amount, string $reason): int
    {
        $reason = $this->guard($admin, $reason);
        $max = max(1, (int) config('coins.admin_gift.max_per_user', 10000));

        if ($amount < 1 || $amount > $max) {
            throw ValidationException::withMessages(['amount' => __('Isi 1 sampai :max Diamond per mentee.', ['max' => number_format($max, 0, ',', '.')])]);
        }

        $recipients = collect($users)->unique('id')->values();
        $limit = max(1, (int) config('coins.admin_gift.max_users_per_send', 2000));

        if ($recipients->count() > $limit) {
            throw ValidationException::withMessages(['users' => __('Maksimal :n mentee sekali kirim.', ['n' => number_format($limit, 0, ',', '.')])]);
        }

        $batch = (string) Str::uuid();
        $sent = 0;

        foreach ($recipients as $user) {
            if ($this->coins->credit($user, $amount, self::LEDGER_REASON, 'admin_gift:'.$batch) > 0) {
                $this->log($admin, $user, AdminGrant::TYPE_DIAMOND, $amount, $reason, $batch);
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Check the admin's role and clean the reason.
     *
     * @throws ValidationException When not allowed or the reason is empty.
     */
    private function guard(User $admin, string $reason): string
    {
        if (! $this->canGrant($admin)) {
            throw ValidationException::withMessages(['admin' => __('Hanya Super Admin dan Co-Admin yang bisa memberi Pro atau Diamond.')]);
        }

        $reason = trim(strip_tags($reason));

        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages(['reason' => __('Tulis alasannya (minimal 5 huruf), untuk catatan tim.')]);
        }

        return mb_substr($reason, 0, 300);
    }

    /**
     * Write one audit row.
     */
    private function log(User $admin, User $user, string $type, ?int $amount, string $reason, ?string $batch, mixed $before = null, mixed $after = null): void
    {
        AdminGrant::query()->create([
            'admin_id' => $admin->id,
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $amount,
            'reason' => $reason,
            'batch' => $batch,
            'pro_until_before' => $before,
            'pro_until_after' => $after,
        ]);
    }
}

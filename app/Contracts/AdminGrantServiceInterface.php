<?php

namespace App\Contracts;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Lets Super Admin and Co-Admin give or take Pro by hand and send Diamond to one mentee or many at once
 * (revisi 2026-12-06). Every grant needs a reason and is written to admin_grants; Diamond goes through the normal
 * ledger (CoinServiceInterface) with a unique reference per send, so a double click never pays twice.
 */
interface AdminGrantServiceInterface
{
    /**
     * Whether this admin may grant Pro or Diamond.
     */
    public function canGrant(User $admin): bool;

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
    public function grantPro(User $admin, User $user, int $days, string $reason, ?string $batch = null): Subscription;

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
    public function revokePro(User $admin, User $user, string $reason): bool;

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
    public function sendDiamond(User $admin, iterable $users, int $amount, string $reason): int;
}

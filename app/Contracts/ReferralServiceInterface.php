<?php

namespace App\Contracts;

use App\Data\PriceQuote;
use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\ReferralCode;
use App\Models\ReferralCommission;
use App\Models\ReferralPayout;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Referral codes: one per mentee, 10% off for the friend. Revisi 2026-12-10 (Farhan): a cute code from the first
 * name, renamable config('referral.max_code_changes') times while unused, a commission for Pro referrers on every
 * paid order made with their code, and payout requests from config('referral.payout_min').
 */
interface ReferralServiceInterface
{
    /**
     * Get the mentee's own code, creating it the first time.
     */
    public function codeFor(User $user): ReferralCode;

    /**
     * Check a code typed by a buyer and work out the discount for the given price.
     *
     * @return array{code: ReferralCode, discount: int}
     *
     * @throws PaymentException With a message safe to show when the code cannot be used.
     */
    public function apply(User $buyer, string $code, PriceQuote $quote): array;

    /**
     * Revisi 2026-12-06: the same 10% on a Diamond purchase (pack or hand-picked amount), once per account for
     * Diamond. It never counts against the one referral use for the 12-month plan, and the other way round.
     *
     * @param  User  $buyer  The mentee buying Diamond.
     * @param  string  $code  The typed referral code.
     * @param  int  $amount  The Diamond price before discounts, in rupiah.
     * @return array{code: ReferralCode, discount: int}
     *
     * @throws PaymentException With a message safe to show when the code cannot be used.
     */
    public function applyToDiamond(User $buyer, string $code, int $amount): array;

    /**
     * Rename the mentee's code. Allowed while no paid order used it, at most config('referral.max_code_changes')
     * times; letters and digits only, unique, never a team-like word.
     *
     * @throws ValidationException With a friendly message under the key "code".
     */
    public function changeCode(User $user, string $code): ReferralCode;

    /**
     * How many renames are left (0 once a paid order used the code).
     */
    public function changesLeft(User $user): int;

    /**
     * Called by the payment webhook for a paid order: when the order used a referral code and its owner is Pro right
     * now, credit config('referral.commission_percent') of the paid amount once. Null when nothing is owed.
     */
    public function recordCommission(Order $order): ?ReferralCommission;

    /**
     * The referrer's totals in rupiah: everything earned, paid out, waiting in a request, and still available.
     *
     * @return array{earned: int, paid: int, pending: int, available: int, closings: int}
     */
    public function earnings(User $user): array;

    /**
     * Ask for the whole available balance. Needs at least config('referral.payout_min') and no request in progress.
     * The team is told by email (queue "reminders") and in Filament.
     *
     * @throws ValidationException With a friendly message.
     */
    public function requestPayout(User $user, string $method, string $account_name, string $account_number): ReferralPayout;

    /**
     * Team decision on a request: paid or rejected (rejected gives the amount back to the balance).
     *
     * @throws ValidationException When the request was already handled or the status is unknown.
     */
    public function resolvePayout(ReferralPayout $payout, string $status, User $admin, ?string $note = null): ReferralPayout;
}

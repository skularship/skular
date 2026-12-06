<?php

namespace App\Contracts;

use App\Data\PriceQuote;
use App\Exceptions\PaymentException;
use App\Models\ReferralCode;
use App\Models\User;

/**
 * Referral codes: one per mentee, 10% off the 12 month plan while launching pricing runs.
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
}

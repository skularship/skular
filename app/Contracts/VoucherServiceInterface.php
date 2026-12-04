<?php

namespace App\Contracts;

use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\User;
use App\Models\UserVoucher;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Vouchers (revisi 2026-12-06): claim a published code, play the checkout gacha / mini game (a few chances a day,
 * won vouchers last a few hours), pick a voucher at checkout and mark it used once the order is paid. Every number
 * is decided here on the server.
 */
interface VoucherServiceInterface
{
    /**
     * Claim a published code once per account.
     *
     * @throws ValidationException When the code is unknown, over, or already claimed.
     */
    public function claim(User $user, string $code): UserVoucher;

    /**
     * Spend one chance on the gacha / mini game.
     *
     * @param  string  $game  gacha | tebak
     * @return array{voucher: UserVoucher|null, spins_left: int}
     *
     * @throws ValidationException When no chance is left today.
     */
    public function spin(User $user, string $game): array;

    /**
     * Chances left today.
     */
    public function spinsLeft(User $user): int;

    /**
     * The mentee's usable vouchers, best first.
     *
     * @return Collection<int, UserVoucher>
     */
    public function usable(User $user): Collection;

    /**
     * Rupiah taken off an amount by a voucher.
     */
    public function discount(UserVoucher $voucher, int $amount): int;

    /**
     * Load a voucher of this mentee that may be used now.
     *
     * @throws PaymentException When it is not theirs, used or expired.
     */
    public function forCheckout(User $user, int $voucher_id): UserVoucher;

    /**
     * Mark the order's voucher as used (called when the order is paid).
     */
    public function markUsed(Order $order): void;
}

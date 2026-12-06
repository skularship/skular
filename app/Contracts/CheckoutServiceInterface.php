<?php

namespace App\Contracts;

use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\User;

/**
 * Turns a product choice into a pending order with a Snap token.
 */
interface CheckoutServiceInterface
{
    /**
     * Create (or reuse a recent identical) pending order and its Snap token.
     *
     * The price is always recalculated here; the browser only sends the product code and an optional referral code.
     * Pass $reuse_pending = false after Snap reported an error, so the next try gets a fresh Snap session.
     *
     * @param  int|null  $voucher_id  A usable claimed voucher of this mentee (revisi 2026-12-06); not combined with a referral code.
     * @param  int|null  $boost_id  A usable gacha win of this mentee: an extra discount on top of the voucher and referral.
     *
     * @throws PaymentException When the plan is not for sale, the referral code is refused, or Midtrans cannot start the payment.
     */
    public function start(User $user, string $product_code, ?string $promo_code = null, bool $reuse_pending = true, ?int $voucher_id = null, ?int $boost_id = null): Order;

    /**
     * Create (or reuse a recent identical) pending order for a Diamond pack. Revisi 2026-12-06 (Farhan): a referral
     * code (10%, once per account for Diamond) and the Lucky Draw discount stack on it, in that order, each on what
     * is left; a claimed voucher code stays for the Pro plan.
     *
     * @throws PaymentException When the pack is not for sale, a discount cannot be used, or Midtrans cannot start.
     */
    public function startCoins(User $user, string $product_code, bool $reuse_pending = true, ?string $promo_code = null, ?int $boost_id = null): Order;

    /**
     * Create (or reuse a recent identical) pending order for a hand-picked amount of Diamond. The price comes from
     * PricingServiceInterface::coinQuote() (volume discount included), then the referral code and the Lucky Draw
     * discount stack as on packs (revisi 2026-12-06). The amount is stored on the order (orders.coin_amount) and
     * credited once by the webhook.
     *
     * @throws PaymentException When the amount is out of range, custom amounts are off, a discount cannot be used, or Midtrans cannot start.
     */
    public function startCustomCoins(User $user, int $diamonds, bool $reuse_pending = true, ?string $promo_code = null, ?int $boost_id = null): Order;
}

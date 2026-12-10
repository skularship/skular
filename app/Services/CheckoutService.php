<?php

namespace App\Services;

use App\Contracts\ActivityTrackerInterface;
use App\Contracts\CheckoutServiceInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\ReferralServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Enums\ActivityName;
use App\Enums\OrderStatus;
use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Creates the pending order for a Premium purchase or a Koin Skular pack and asks Midtrans for a Snap token.
 */
class CheckoutService implements CheckoutServiceInterface
{
    /**
     * Minutes a pending order with a token can be reused instead of creating a new one.
     */
    public const REUSE_MINUTES = 20;

    /**
     * Inject the pricing source and the payment provider.
     */
    public function __construct(
        private readonly PricingServiceInterface $pricing,
        private readonly PaymentGatewayInterface $gateway,
        private readonly ReferralServiceInterface $referrals,
        private readonly ActivityTrackerInterface $tracker,
        private readonly VoucherServiceInterface $vouchers,
    ) {}

    /**
     * Create (or reuse a recent identical) pending order and its Snap token.
     *
     * The price is always recalculated here; the browser only sends the product code and an optional referral code.
     * Pass $reuse_pending = false after Snap reported an error, so the next try gets a fresh Snap session
     * (the old order stays pending until Midtrans or payments:reconcile-pending ends it).
     *
     * @throws PaymentException When the plan is not for sale or Midtrans cannot start the payment.
     */
    public function start(User $user, string $product_code, ?string $promo_code = null, bool $reuse_pending = true, ?int $voucher_id = null, ?int $boost_id = null): Order
    {
        $product = $this->pricing->product($product_code);
        $quote = $this->pricing->quote($product_code);

        if ($product === null || $quote === null || $product->isCoinPack()) {
            throw PaymentException::productUnavailable();
        }

        $this->tracker->track(ActivityName::CheckoutStarted, ['product' => $product_code], $user);

        $amount = $quote->amount;
        $discount = 0;
        $referral = null;

        $has_promo = $promo_code !== null && trim($promo_code) !== '';
        $voucher = null;

        if ($has_promo && $voucher_id !== null && ! (bool) config('voucher.stack_with_referral', true)) {
            throw PaymentException::promoInvalid(__('Pilih salah satu ya: kode referral atau voucher.'));
        }

        // Revisi 2026-12-05 (keputusan Farhan): referral, voucher code and gacha are different discounts and stack,
        // always in this order and each on what is left: referral 10%, then the voucher, then the gacha boost.
        if ($has_promo) {
            ['code' => $referral, 'discount' => $discount] = $this->referrals->apply($user, (string) $promo_code, $quote);
            $amount -= $discount;
        }

        // Revisi 2026-12-06: a voucher (claimed code or gacha) takes its percent off, computed here on the server.
        if ($voucher_id !== null) {
            $voucher = $this->vouchers->forCheckout($user, $voucher_id);
            $voucher_discount = $this->vouchers->discount($voucher, $amount);
            $amount -= $voucher_discount;
            $discount += $voucher_discount;
        }

        // The gacha win is an extra discount on what is left, stacking with the voucher and the referral code.
        $boost = null;

        if ($boost_id !== null) {
            $boost = $this->vouchers->forBoost($user, $boost_id);
            $boost_discount = $this->vouchers->discount($boost, $amount);
            $amount -= $boost_discount;
            $discount += $boost_discount;
        }

        // Keputusan Farhan 2026-12-08: the stacked discounts never take a Pro order below the floor.
        $floor = $this->pricing->proFloor($quote->amount);

        if ($amount < $floor) {
            $discount = max(0, $discount - ($floor - $amount));
            $amount = $floor;
        }

        $reusable = ! $reuse_pending ? null : Order::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('amount', $amount)
            ->where('promo_code', $referral?->code)
            ->where('user_voucher_id', $voucher?->id)
            ->where('gacha_voucher_id', $boost?->id)
            ->where('status', OrderStatus::Pending)
            ->whereNotNull('snap_token')
            ->where('created_at', '>=', now()->subMinutes(self::REUSE_MINUTES))
            ->latest('id')
            ->first();

        if ($reusable instanceof Order) {
            return $reusable;
        }

        $order = Order::query()->create([
            'order_id' => 'SKL-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
            'user_id' => $user->id,
            'product_id' => $product->id,
            'amount' => $amount,
            'promo_code' => $referral?->code,
            'referrer_user_id' => $referral?->user_id,
            'discount_amount' => $discount,
            'user_voucher_id' => $voucher?->id,
            'gacha_voucher_id' => $boost?->id,
            'status' => OrderStatus::Pending,
        ]);

        return $this->withSnapToken($order, $user, $product);
    }

    /**
     * {@inheritDoc}
     */
    public function startCoins(User $user, string $product_code, bool $reuse_pending = true, ?string $promo_code = null, ?int $boost_id = null): Order
    {
        $product = $this->pricing->product($product_code);

        if ($product === null || ! $product->isCoinPack()) {
            throw PaymentException::productUnavailable();
        }

        $this->tracker->track(ActivityName::CheckoutStarted, ['product' => $product_code], $user);

        return $this->diamondOrder($user, $product, $product->price_normal, null, $reuse_pending, $promo_code, $boost_id);
    }

    /**
     * {@inheritDoc}
     */
    public function startCustomCoins(User $user, int $diamonds, bool $reuse_pending = true, ?string $promo_code = null, ?int $boost_id = null): Order
    {
        $quote = $this->pricing->coinQuote($diamonds);
        $product = $this->pricing->product((string) config('coins.custom.product_code', 'diamond_custom'));

        if ($quote === null || $product === null) {
            throw PaymentException::customDiamondUnavailable();
        }

        $this->tracker->track(ActivityName::CheckoutStarted, ['product' => $product->code, 'diamonds' => $diamonds], $user);

        return $this->diamondOrder($user, $product, $quote['price'], $diamonds, $reuse_pending, $promo_code, $boost_id);
    }

    /**
     * A Diamond order with the referral code and then the Lucky Draw discount, each on what is left (revisi
     * 2026-12-06), reusing a recent identical pending order.
     *
     * @param  int|null  $diamonds  The hand-picked amount (null for a pack).
     *
     * @throws PaymentException When a discount cannot be used or Midtrans cannot start.
     */
    private function diamondOrder(User $user, Product $product, int $price, ?int $diamonds, bool $reuse_pending, ?string $promo_code, ?int $boost_id): Order
    {
        $amount = $price;
        $discount = 0;
        $referral = null;

        if ($promo_code !== null && trim($promo_code) !== '') {
            ['code' => $referral, 'discount' => $discount] = $this->referrals->applyToDiamond($user, $promo_code, $amount);
            $amount -= $discount;
        }

        $boost = null;

        if ($boost_id !== null) {
            $boost = $this->vouchers->forDiamondBoost($user, $boost_id);
            $boost_discount = $this->vouchers->discount($boost, $amount);
            $amount -= $boost_discount;
            $discount += $boost_discount;
        }

        $reusable = ! $reuse_pending ? null : Order::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('coin_amount', $diamonds)
            ->where('amount', $amount)
            ->where('promo_code', $referral?->code)
            ->where('gacha_voucher_id', $boost?->id)
            ->where('status', OrderStatus::Pending)
            ->whereNotNull('snap_token')
            ->where('created_at', '>=', now()->subMinutes(self::REUSE_MINUTES))
            ->latest('id')
            ->first();

        if ($reusable instanceof Order) {
            return $reusable;
        }

        $order = Order::query()->create([
            'order_id' => 'SKL-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
            'user_id' => $user->id,
            'product_id' => $product->id,
            'amount' => $amount,
            'promo_code' => $referral?->code,
            'referrer_user_id' => $referral?->user_id,
            'discount_amount' => $discount,
            'gacha_voucher_id' => $boost?->id,
            'coin_amount' => $diamonds,
            'status' => OrderStatus::Pending,
        ]);

        return $this->withSnapToken($order, $user, $product);
    }

    /**
     * Ask Midtrans for the Snap token of a new order; a failure marks the order failed.
     *
     * @throws PaymentException When Midtrans cannot start the payment.
     */
    private function withSnapToken(Order $order, User $user, Product $product): Order
    {
        try {
            $order->snap_token = $this->gateway->createSnapToken($order, $user, $product);
            $order->save();
        } catch (PaymentException $exception) {
            $order->status = OrderStatus::Failed;
            $order->save();

            throw $exception;
        }

        return $order;
    }
}

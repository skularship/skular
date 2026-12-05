<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Carbon\CarbonImmutable;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One purchase attempt of a Premium plan. The amount is fixed at creation so a
 * later price change never alters a pending order; Pro is activated only when
 * the verified Midtrans notification marks the order as paid.
 *
 * @property int $id
 * @property string $order_id Unique id sent to Midtrans.
 * @property int $user_id
 * @property int $product_id
 * @property int $amount Whole rupiah.
 * @property string|null $promo_code
 * @property int|null $referrer_user_id Owner of the referral code used, for future rewards.
 * @property int $discount_amount Rupiah taken off by a referral code or a voucher.
 * @property OrderStatus $status
 * @property string|null $snap_token
 * @property string|null $midtrans_transaction_id
 * @property string|null $payment_type
 * @property CarbonImmutable|null $paid_at
 * @property int|null $user_voucher_id Voucher used for this order (revisi 2026-12-06); its discount is in discount_amount.
 * @property int|null $gacha_voucher_id Gacha discount ("diskon tambahan") stacked on this order; also in discount_amount.
 * @property int|null $coin_amount Hand-picked Diamond of a custom top-up (revisi 2026-12-05); null = the product's amount.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read Product $product
 * @property-read User|null $referrer
 * @property-read UserVoucher|null $voucher
 * @property-read UserVoucher|null $gachaVoucher
 */
#[Fillable([
    'order_id',
    'user_id',
    'product_id',
    'amount',
    'promo_code',
    'referrer_user_id',
    'discount_amount',
    'status',
    'snap_token',
    'midtrans_transaction_id',
    'payment_type',
    'paid_at',
    'user_voucher_id',
    'gacha_voucher_id',
    'coin_amount',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'coin_amount' => 'integer',
            'status' => OrderStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Get the route key so status URLs use the public order id, not the row id.
     */
    public function getRouteKeyName(): string
    {
        return 'order_id';
    }

    /**
     * Get the mentee who placed the order.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the purchased plan.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the owner of the referral code used on this order, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_user_id');
    }

    /**
     * Get the voucher used on this order, if any.
     *
     * @return BelongsTo<UserVoucher, $this>
     */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(UserVoucher::class, 'user_voucher_id');
    }

    /**
     * Get the gacha discount stacked on this order, if any.
     *
     * @return BelongsTo<UserVoucher, $this>
     */
    public function gachaVoucher(): BelongsTo
    {
        return $this->belongsTo(UserVoucher::class, 'gacha_voucher_id');
    }
}

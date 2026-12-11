<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A referral commission (revisi 2026-12-10): the share a Pro referrer earned from one paid order made with their
 * code. Written once per order by the payment webhook (order_id is unique) and never changed.
 *
 * @property int $id
 * @property int $referrer_user_id
 * @property int $order_id
 * @property int $order_amount
 * @property int $percent
 * @property int $amount
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $referrer
 * @property-read Order $order
 */
#[Fillable(['referrer_user_id', 'order_id', 'order_amount', 'percent', 'amount'])]
class ReferralCommission extends Model
{
    /**
     * The mentee who owns the code.
     *
     * @return BelongsTo<User, $this>
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_user_id');
    }

    /**
     * The paid order the commission came from.
     *
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Cast the numbers.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_amount' => 'integer',
            'percent' => 'integer',
            'amount' => 'integer',
        ];
    }
}

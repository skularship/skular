<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A voucher one mentee owns: claimed from a VoucherCode or won in the checkout gacha / mini game. Used once, when
 * an order with it is paid (PaymentWebhookService).
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $voucher_code_id
 * @property string $code Short unique code shown to the mentee.
 * @property int $percent
 * @property string $source claim | gacha | tebak | nudge (personal code from the Pro nudge) | surprise (once, from the code info in Toko)
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $used_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read VoucherCode|null $voucherCode
 */
#[Fillable(['user_id', 'voucher_code_id', 'code', 'percent', 'source', 'expires_at', 'used_at'])]
class UserVoucher extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'percent' => 'integer',
            'expires_at' => 'immutable_datetime',
            'used_at' => 'immutable_datetime',
        ];
    }

    /**
     * The owner.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The code it was claimed from.
     *
     * @return BelongsTo<VoucherCode, $this>
     */
    public function voucherCode(): BelongsTo
    {
        return $this->belongsTo(VoucherCode::class);
    }

    /**
     * Vouchers that are not used and not expired.
     *
     * @param  Builder<UserVoucher>  $query
     * @return Builder<UserVoucher>
     */
    public function scopeUsable(Builder $query): Builder
    {
        return $query->whereNull('used_at')->where(fn (Builder $inner): Builder => $inner->whereNull('expires_at')->orWhere('expires_at', '>', CarbonImmutable::now()));
    }

    /**
     * Whether the voucher can still be used.
     */
    public function isUsable(): bool
    {
        return $this->used_at === null && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}

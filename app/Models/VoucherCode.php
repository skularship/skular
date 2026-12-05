<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A voucher code the team publishes (Filament, Pembayaran > Voucher). Each account may claim it once; the claim
 * becomes a UserVoucher of the same percent.
 *
 * @property int $id
 * @property string $code Upper-case code mentees type.
 * @property string|null $label Short description for the team.
 * @property int $percent Discount, clamped to config('voucher.min_percent'..'max_percent').
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property int|null $max_claims Null = unlimited.
 * @property int $claimed_count
 * @property int|null $valid_hours How long a claimed voucher lasts; null = until ends_at.
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, UserVoucher> $claims
 */
#[Fillable(['code', 'label', 'percent', 'starts_at', 'ends_at', 'max_claims', 'claimed_count', 'valid_hours', 'is_active'])]
class VoucherCode extends Model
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
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'max_claims' => 'integer',
            'claimed_count' => 'integer',
            'valid_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The vouchers claimed from this code.
     *
     * @return HasMany<UserVoucher, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(UserVoucher::class);
    }

    /**
     * Whether the code can be claimed right now.
     */
    public function isClaimable(): bool
    {
        $now = CarbonImmutable::now();

        return $this->is_active
            && ($this->starts_at === null || $this->starts_at->lte($now))
            && ($this->ends_at === null || $this->ends_at->gt($now))
            && ($this->max_claims === null || $this->claimed_count < $this->max_claims);
    }
}

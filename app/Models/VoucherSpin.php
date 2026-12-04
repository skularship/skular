<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One gacha / mini game spin at checkout (config('voucher.spins_per_day') per account per day).
 *
 * @property int $id
 * @property int $user_id
 * @property string $game gacha | tebak
 * @property int|null $percent Won discount, null = zonk.
 * @property int|null $user_voucher_id
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['user_id', 'game', 'percent', 'user_voucher_id'])]
class VoucherSpin extends Model
{
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['percent' => 'integer', 'created_at' => 'immutable_datetime'];
    }
}

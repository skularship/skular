<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A payout request for referral commissions (revisi 2026-12-10). The mentee asks from the minimum in
 * config('referral.payout_min'); the team transfers manually and marks it paid or rejected in Filament.
 * A rejected request gives the amount back to the available balance. Rows are never deleted.
 *
 * @property int $id
 * @property int $user_id
 * @property int $amount
 * @property string $method
 * @property string $account_name
 * @property string $account_number
 * @property string $status
 * @property string|null $admin_note
 * @property int|null $handled_by
 * @property CarbonImmutable|null $handled_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read User|null $handler
 */
#[Fillable(['user_id', 'amount', 'method', 'account_name', 'account_number', 'status', 'admin_note', 'handled_by', 'handled_at'])]
class ReferralPayout extends Model
{
    public const string STATUS_PENDING = 'pending';

    public const string STATUS_PAID = 'paid';

    public const string STATUS_REJECTED = 'rejected';

    /**
     * The mentee asking for the payout.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The team member who handled it.
     *
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * The status in Indonesian.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => __('Sudah ditransfer'),
            self::STATUS_REJECTED => __('Ditolak'),
            default => __('Diproses'),
        };
    }

    /**
     * Cast the numbers and dates.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'handled_at' => 'datetime',
        ];
    }
}

<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change of a mentee's Koin Skular balance (append-only ledger). A reference is unique per mentee, so a paid
 * order or a game action is never counted twice.
 *
 * @property int $id
 * @property int $user_id
 * @property int $amount Positive = credit, negative = spend.
 * @property int $balance_after
 * @property string $reason topup | game_earn | game_spend | admin
 * @property string|null $reference
 * @property CarbonImmutable|null $created_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'amount', 'balance_after', 'reason', 'reference', 'created_at'])]
class CoinTransaction extends Model
{
    /**
     * Ledger rows only carry a creation time.
     */
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    /**
     * Get the owner of this change.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

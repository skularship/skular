<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A team grant waiting for an email (revisi 2026-12-06): Pro (Terbatas) days and/or Diamond, applied once by
 * AdminGrantService::applyPendingGrants() when an account with that email is verified. Never deleted.
 *
 * @property int $id
 * @property string $email Lowercase email the grant waits for.
 * @property int|null $pro_days
 * @property bool $pro_limited Pro Terbatas (no Pro Diamond price) instead of full Pro.
 * @property int|null $diamond
 * @property string $reason
 * @property int|null $user_id Account that received it.
 * @property CarbonImmutable|null $applied_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $user
 */
#[Fillable(['email', 'pro_days', 'pro_limited', 'diamond', 'reason'])]
class PendingGrant extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pro_days' => 'integer',
            'pro_limited' => 'boolean',
            'diamond' => 'integer',
            'applied_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * The account that received the grant.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

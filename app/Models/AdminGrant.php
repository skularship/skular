<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One manual grant by an admin (revisi 2026-12-06): Pro switched on or extended, Pro switched off, or Diamond sent.
 * Written only by AdminGrantService, never edited, so the team can always see who gave what and why.
 *
 * @property int $id
 * @property int|null $admin_id Admin who did it; null once that account is deleted.
 * @property int $user_id Mentee who received it.
 * @property string $type pro_grant | pro_revoke | diamond
 * @property int|null $amount Days of Pro (pro_grant) or Diamond (diamond).
 * @property string $reason
 * @property string|null $batch Shared id of one bulk send.
 * @property CarbonImmutable|null $pro_until_before Pro end date before a Pro change.
 * @property CarbonImmutable|null $pro_until_after Pro end date after a Pro change.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $admin
 * @property-read User $user
 */
#[Fillable(['admin_id', 'user_id', 'type', 'amount', 'reason', 'batch', 'pro_until_before', 'pro_until_after'])]
class AdminGrant extends Model
{
    public const TYPE_PRO_GRANT = 'pro_grant';

    public const TYPE_PRO_REVOKE = 'pro_revoke';

    public const TYPE_DIAMOND = 'diamond';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'pro_until_before' => 'datetime',
            'pro_until_after' => 'datetime',
        ];
    }

    /**
     * Admin who made the grant.
     *
     * @return BelongsTo<User, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Mentee who received it.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One purchase from the Diamond shop (revisi 2026-12-08). Instant items (extra AI help) are stored as done; requests
 * (private event seat, coaching) stay pending until the team handles them in Filament.
 *
 * @property int $id
 * @property int $user_id
 * @property string $item Key of config('coins.shop').
 * @property int $cost Diamond spent.
 * @property string $status pending | done | cancelled
 * @property string|null $note Note from the team.
 * @property CarbonImmutable|null $handled_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'item', 'cost', 'status', 'note', 'handled_at'])]
class DiamondRedemption extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_DONE = 'done';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cost' => 'integer',
            'handled_at' => 'datetime',
        ];
    }

    /**
     * The mentee who redeemed.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Title of the item from config, or its key when the item was removed later.
     */
    public function itemTitle(): string
    {
        return (string) config('coins.shop.'.$this->item.'.title', $this->item);
    }
}

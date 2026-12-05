<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Owned character, permanent upgrade level, or consumable booster stock for a mentee in a Skular Arcade game.
 *
 * @property int $id
 * @property int $user_id
 * @property string $game_slug
 * @property string $item_key
 * @property int $level
 * @property int $quantity
 * @property bool $equipped
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
class GameInventory extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_slug',
        'item_key',
        'level',
        'quantity',
        'equipped',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'quantity' => 'integer',
            'equipped' => 'boolean',
        ];
    }

    /**
     * The mentee who owns this item.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

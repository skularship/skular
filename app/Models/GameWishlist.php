<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One mentee's wishlist entry for an upcoming Skular game (used to gauge real player demand).
 *
 * @property int $id
 * @property int $user_id
 * @property string $game_slug
 * @property CarbonInterface|null $created_at
 */
class GameWishlist extends Model
{
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_slug',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

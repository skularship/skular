<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Recorded run score for a Skular Arcade game (Skular Bird, Skular Run, Skular vs Zombie).
 *
 * @property int $id
 * @property int $user_id
 * @property string $game_slug
 * @property int $score
 * @property array<string, mixed>|null $meta
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
class GameScore extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_slug',
        'score',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'meta' => 'array',
        ];
    }

    /**
     * The mentee who achieved this score.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

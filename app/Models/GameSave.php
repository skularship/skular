<?php

namespace App\Models;

use Database\Factories\GameSaveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A mentee's saved progress in one game (revisi 2026-12-10): the game's own profile (heroes, skins, levels,
 * history) stored as JSON so it follows the account across devices and logins. The game is an untrusted
 * client: Diamond never lives here, only in the coin ledger.
 *
 * @property int $id
 * @property int $user_id
 * @property string $game Game key from config('game.saves.games').
 * @property array<string, mixed> $data The game's profile snapshot.
 * @property int $version Bumped on every save.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'game', 'data', 'version'])]
class GameSave extends Model
{
    /** @use HasFactory<GameSaveFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'version' => 'integer',
        ];
    }

    /**
     * The mentee who owns this save.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

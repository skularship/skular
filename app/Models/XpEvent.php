<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * XP earned by a mentee for one action. The source key is unique per mentee,
 * so saving the same thing twice never gives XP twice.
 *
 * @property int $id
 * @property int $user_id
 * @property string $source
 * @property int $points
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['user_id', 'source', 'points', 'created_at'])]
class XpEvent extends Model
{
    /**
     * XP events are append-only and only carry a creation time.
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
            'points' => 'integer',
        ];
    }
}

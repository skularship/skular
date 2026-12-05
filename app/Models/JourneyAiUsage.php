<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * How many Kenali Diri AI requests (draft or tidy) a mentee used on one day.
 *
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $usage_date
 * @property int $used
 * @property int $bonus Extra requests bought with Diamond for this day.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['user_id', 'usage_date', 'used', 'bonus'])]
class JourneyAiUsage extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'usage_date' => 'date',
            'used' => 'integer',
            'bonus' => 'integer',
        ];
    }
}

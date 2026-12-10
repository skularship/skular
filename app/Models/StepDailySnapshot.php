<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Daily completion snapshot of one Daftar step over every mentee (P1 2026-12-08, objektif 3), written by
 * `php artisan steps:snapshot`. Aggregates only, no mentee id.
 *
 * @property int $id
 * @property CarbonImmutable $date WIB date of the snapshot.
 * @property string $step_key Path key from config('journey.path').
 * @property int $on_path Chosen scholarships whose path has this step.
 * @property int $done Of those, the step is done.
 * @property int $current Of those, the step is "Langkah hari ini".
 * @property int $opened Mentees who opened the step sheet in the last 7 days.
 * @property int $stuck Current for longer than journey.analytics.stuck_days.
 * @property int $confused "Bingung" answers in the last 7 days.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['date', 'step_key', 'on_path', 'done', 'current', 'opened', 'stuck', 'confused'])]
class StepDailySnapshot extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'on_path' => 'integer',
            'done' => 'integer',
            'current' => 'integer',
            'opened' => 'integer',
            'stuck' => 'integer',
            'confused' => 'integer',
        ];
    }
}

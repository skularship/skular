<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Daily completion of one Daftar step for one scholarship (2026-12-09), written by `php artisan steps:snapshot`.
 * Aggregates only, no mentee id. Step key `_all` counts applications with every counted step done.
 *
 * @property int $id
 * @property CarbonImmutable $date WIB date of the snapshot.
 * @property int $scholarship_id
 * @property string $step_key Path key from config('journey.path'), or `_all`.
 * @property int $on_path Applications of this scholarship whose path has this step.
 * @property int $done Of those, the step is done.
 * @property int $current Of those, the step is "Langkah hari ini".
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Scholarship|null $scholarship
 */
#[Fillable(['date', 'scholarship_id', 'step_key', 'on_path', 'done', 'current'])]
class ScholarshipStepSnapshot extends Model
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
            'scholarship_id' => 'integer',
            'on_path' => 'integer',
            'done' => 'integer',
            'current' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * The scholarship these numbers belong to.
     *
     * @return BelongsTo<Scholarship, $this>
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }
}

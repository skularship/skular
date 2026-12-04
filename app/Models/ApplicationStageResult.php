<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A result the mentee reported for one selection stage of a scholarship (Lapor hasil).
 *
 * @property int $id
 * @property int $scholarship_application_id
 * @property string $stage
 * @property string $outcome lolos | tidak
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ScholarshipApplication $application
 */
#[Fillable(['scholarship_application_id', 'stage', 'outcome'])]
class ApplicationStageResult extends Model
{
    /**
     * Get the scholarship application this result belongs to.
     *
     * @return BelongsTo<ScholarshipApplication, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(ScholarshipApplication::class, 'scholarship_application_id');
    }
}

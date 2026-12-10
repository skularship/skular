<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One action of a mentee on a Daftar step (P1 2026-12-08, objektif 3): open the step sheet, download the Paket Daftar,
 * or go to the official site. Ids and keys only, no text. Written through StepAnalyticsServiceInterface::record().
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $scholarship_application_id
 * @property string $step_key Path key from config('journey.path'), or "info" (detail page of a scholarship).
 * @property string $event open | export | official_link.
 * @property CarbonImmutable|null $created_at
 * @property-read User $user
 * @property-read ScholarshipApplication|null $application
 */
#[Fillable(['user_id', 'scholarship_application_id', 'step_key', 'event', 'created_at'])]
class StepEvent extends Model
{
    /**
     * Events are append-only, there is no updated_at.
     */
    public const UPDATED_AT = null;

    /**
     * Get the mentee.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the chosen scholarship the step belongs to.
     *
     * @return BelongsTo<ScholarshipApplication, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(ScholarshipApplication::class, 'scholarship_application_id');
    }
}

<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One "Jelas / Bingung" answer of a mentee for one step of one chosen scholarship on Daftar (Feedback T1, 2026-12-08).
 *
 * @property int $id
 * @property int $user_id
 * @property int $scholarship_application_id
 * @property string $step_key Path key from config('journey.path') (syarat, berkas, esai, ...).
 * @property string $verdict clear | confused.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read ScholarshipApplication $application
 */
#[Fillable(['user_id', 'scholarship_application_id', 'step_key', 'verdict'])]
class StepFeedback extends Model
{
    /**
     * The table name ("feedbacks", like match_feedbacks).
     *
     * @var string
     */
    protected $table = 'step_feedbacks';

    /**
     * Get the mentee who answered.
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

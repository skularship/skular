<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The mentee's answer to one Kenali Diri question (Langkah 2 and 3).
 *
 * One row per mentee per question key; saving again updates the body and
 * increments attempts. When the mentee started from an AI text, mode is "ai"
 * and originality records how much of the saved answer is in their own words.
 *
 * @property int $id
 * @property int $user_id
 * @property string $question_key
 * @property string $body
 * @property string $mode
 * @property int|null $journey_ai_draft_id
 * @property int|null $originality
 * @property int $attempts
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read JourneyAiDraft|null $draft
 */
#[Fillable(['user_id', 'question_key', 'body', 'mode', 'journey_ai_draft_id', 'originality', 'attempts'])]
class JourneyAnswer extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'originality' => 'integer',
            'attempts' => 'integer',
        ];
    }

    /**
     * Get the mentee who wrote the answer.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the AI text the mentee started from, if any.
     *
     * @return BelongsTo<JourneyAiDraft, $this>
     */
    public function draft(): BelongsTo
    {
        return $this->belongsTo(JourneyAiDraft::class, 'journey_ai_draft_id');
    }
}

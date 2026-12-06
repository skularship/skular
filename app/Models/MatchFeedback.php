<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A mentee's answer to "Seberapa cocok sama dirimu?" (revisi 2026-12-06): how well the recommendations or one
 * scholarship match fit them, 1 (nggak cocok) to 5 (cocok banget).
 *
 * @property int $id
 * @property int $user_id
 * @property string $context rekomendasi | beasiswa
 * @property int|null $scholarship_id The scholarship rated (context beasiswa), or null.
 * @property int $rating 1-5.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Scholarship|null $scholarship
 */
#[Fillable(['user_id', 'context', 'scholarship_id', 'rating'])]
class MatchFeedback extends Model
{
    /**
     * @var string
     */
    protected $table = 'match_feedbacks';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    /**
     * The mentee who rated.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The scholarship rated, if any.
     *
     * @return BelongsTo<Scholarship, $this>
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }
}

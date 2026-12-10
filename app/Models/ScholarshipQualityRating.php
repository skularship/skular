<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ScholarshipQualityRatingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One rating of a scholarship's data quality (revisi 2026-12-10, rating kualitas data). Append-only history written by
 * ScholarshipQualityService: the current rating lives on the scholarship row, this log keeps who rated what, when, and
 * how many mentee reports were open at that moment.
 *
 * @property int $id
 * @property int $scholarship_id
 * @property int|null $user_id Admin who rated; null for the automatic curation rating or once the account is deleted.
 * @property int $rating 1-5.
 * @property string $source curated | admin.
 * @property string|null $note Why the admin gave this rating.
 * @property int $reports_count Mentee reports about the data since the previous rating, at the time of rating.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Scholarship $scholarship
 * @property-read User|null $user
 */
#[Fillable([
    'scholarship_id',
    'user_id',
    'rating',
    'source',
    'note',
    'reports_count',
])]
class ScholarshipQualityRating extends Model
{
    /** @use HasFactory<ScholarshipQualityRatingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'reports_count' => 'integer',
        ];
    }

    /**
     * Get the rated scholarship.
     *
     * @return BelongsTo<Scholarship, $this>
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    /**
     * Get the admin who gave the rating.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

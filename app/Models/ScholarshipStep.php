<?php

namespace App\Models;

use App\Enums\ScholarshipStepKind;
use App\Services\ContentCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One special selection step of a scholarship ("Tahapan khusus"): written by the product team, or by the AI analysis
 * while the scholarship is still "Hanya informasi" (source = ai, not checked by the team yet). Mentees see every
 * step the same way; the source is only shown in the admin.
 *
 * @property int $id
 * @property int $scholarship_id
 * @property int $position
 * @property ScholarshipStepKind $kind
 * @property string $title
 * @property string|null $body What to do, in short casual sentences.
 * @property string|null $example A filled, good example of the result.
 * @property string|null $timing When it usually happens (free text, e.g. "2 minggu setelah berkas ditutup").
 * @property string $source ai | team
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Scholarship $scholarship
 */
#[Fillable(['scholarship_id', 'position', 'kind', 'title', 'body', 'example', 'timing', 'source'])]
class ScholarshipStep extends Model
{
    public const SOURCE_AI = 'ai';

    public const SOURCE_TEAM = 'team';

    /**
     * Flush cached catalog data when a step changes.
     */
    protected static function booted(): void
    {
        static::saved(fn () => ContentCache::bump());
        static::deleted(fn () => ContentCache::bump());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ScholarshipStepKind::class,
            'position' => 'integer',
        ];
    }

    /**
     * Get the scholarship this step belongs to.
     *
     * @return BelongsTo<Scholarship, $this>
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    /**
     * Whether the AI wrote this step and the team has not checked it yet.
     */
    public function isFromAi(): bool
    {
        return $this->source === self::SOURCE_AI;
    }
}

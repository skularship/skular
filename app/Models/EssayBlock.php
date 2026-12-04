<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One block of a scholarship essay written per block (Hook, Perkenalan, Masalah, Bukti, Kontribusi, Penutup).
 *
 * @property int $id
 * @property int $scholarship_application_id
 * @property string $block_key
 * @property string|null $body
 * @property bool $is_done
 * @property int|null $journey_ai_draft_id
 * @property int|null $originality
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ScholarshipApplication $application
 */
#[Fillable(['scholarship_application_id', 'block_key', 'body', 'is_done', 'journey_ai_draft_id', 'originality'])]
class EssayBlock extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_done' => 'boolean',
            'originality' => 'integer',
        ];
    }

    /**
     * Get the scholarship application this block belongs to.
     *
     * @return BelongsTo<ScholarshipApplication, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(ScholarshipApplication::class, 'scholarship_application_id');
    }
}

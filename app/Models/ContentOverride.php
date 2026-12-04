<?php

namespace App\Models;

use App\Services\ContentCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A text shown to mentees that Admin Product changed in place.
 *
 * The key names the element (for example "journey.steps.l2.questions.swot.s.title"
 * or "ui.dashboard.next.eyebrow"); the value replaces the default text.
 *
 * @property int $id
 * @property string $key
 * @property string $value
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['key', 'value', 'updated_by'])]
class ContentOverride extends Model
{
    /**
     * Flush cached content whenever an override changes.
     */
    protected static function booted(): void
    {
        static::saved(function (): void {
            ContentCache::bump();
        });
        static::deleted(function (): void {
            ContentCache::bump();
        });
    }
}

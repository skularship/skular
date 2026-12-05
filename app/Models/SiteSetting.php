<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One live override of a config value from Pengaturan Situs (revisi 2026-12-05). The value is stored as JSON, so
 * null, numbers, lists and maps keep their type. Only SiteSettingService writes these rows.
 *
 * @property int $id
 * @property string $key Config key, e.g. coins.shop.coaching.cost.
 * @property mixed $value Decoded JSON value.
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $editor
 */
#[Fillable(['key', 'value', 'updated_by'])]
class SiteSetting extends Model
{
    /**
     * JSON value with its original type (null stays null).
     *
     * @return Attribute<mixed, mixed>
     */
    protected function value(): Attribute
    {
        return Attribute::make(
            get: fn (?string $raw): mixed => $raw === null ? null : json_decode($raw, true),
            set: fn (mixed $value): string => (string) json_encode($value, JSON_UNESCAPED_UNICODE),
        );
    }

    /**
     * The admin who last changed this setting.
     *
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

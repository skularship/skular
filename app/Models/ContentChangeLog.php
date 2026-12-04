<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One save by Admin Product: who, when, which page and element, and the
 * before and after values that Super Admin sees rendered side by side.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $page
 * @property string $element_key
 * @property string|null $element_label
 * @property string $subject_type text | scholarship
 * @property int|null $subject_id
 * @property array<string, mixed>|null $before
 * @property array<string, mixed>|null $after
 * @property CarbonImmutable|null $reverted_at
 * @property int|null $reverted_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $user
 * @property-read User|null $reverter
 */
#[Fillable([
    'user_id',
    'page',
    'element_key',
    'element_label',
    'subject_type',
    'subject_id',
    'before',
    'after',
    'reverted_at',
    'reverted_by',
])]
class ContentChangeLog extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'reverted_at' => 'datetime',
        ];
    }

    /**
     * Get the Admin Product user who saved the change.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the Super Admin who restored the previous version.
     *
     * @return BelongsTo<User, $this>
     */
    public function reverter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reverted_by');
    }
}

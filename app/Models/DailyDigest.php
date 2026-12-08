<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The daily "5 hal yang perlu diperbaiki hari ini" list (objektif 3, keputusan Farhan 2026-12-08), written by
 * `php artisan digest:daily` (DailyDigestServiceInterface). Aggregates only, no mentee id.
 *
 * @property int $id
 * @property CarbonImmutable $date WIB date of the digest.
 * @property list<array{kind: string, view: string, title: string, detail: string, count: int, score: int, target: string|null}> $items
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['date', 'items'])]
class DailyDigest extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'items' => 'array',
        ];
    }
}

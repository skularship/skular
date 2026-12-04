<?php

namespace App\Models;

use App\Services\ContentCache;
use Carbon\CarbonImmutable;
use Database\Factories\LandingAnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One message of the rotating announcement bar at the top of the landing page.
 *
 * Managed by the team in Filament (Konten Publik > Pengumuman landing). Every
 * save or delete bumps ContentCache so the landing page shows the change at once.
 *
 * @property int $id
 * @property string $message
 * @property string|null $link_url
 * @property string|null $link_label
 * @property bool $is_active
 * @property int $sort_order
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'message',
    'link_url',
    'link_label',
    'is_active',
    'sort_order',
    'starts_at',
    'ends_at',
])]
class LandingAnnouncement extends Model
{
    /** @use HasFactory<LandingAnnouncementFactory> */
    use HasFactory;

    /**
     * Invalidate the cached landing announcements after every change.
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

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    /**
     * Scope the query to switched-on announcements in display order.
     *
     * The time window is checked when reading (LandingAnnouncementService), so
     * a cached list still respects starts_at and ends_at.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function activeOrdered(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}

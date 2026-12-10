<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One full page view for behaviour analytics (revisi 2026-12-05). Written only through
 * BehaviorTrackerInterface; only duration_seconds is updated afterwards, by the page's own visit.
 *
 * @property int $id
 * @property string $token Random id the page sends back with its visible time.
 * @property int|null $user_id
 * @property string $visit_key Random id of the browsing session (kept in the session, survives login).
 * @property string $path
 * @property string|null $route_name
 * @property string|null $variant Daftar view of a Daftar visit (jalan | simpel), null elsewhere.
 * @property string|null $previous_path Page viewed just before in the same visit (flows).
 * @property string $source Traffic source of the visit (direct, google, instagram, internal, ...).
 * @property string|null $referrer_host
 * @property string|null $utm_campaign
 * @property string $device mobile or desktop.
 * @property int|null $duration_seconds Visible time on the page, sent by the browser (capped).
 * @property CarbonImmutable $viewed_at
 * @property-read User|null $user
 */
#[Fillable(['token', 'user_id', 'visit_key', 'path', 'route_name', 'variant', 'previous_path', 'source', 'referrer_host', 'utm_campaign', 'device', 'duration_seconds', 'viewed_at'])]
class PageView extends Model
{
    /**
     * Only viewed_at is kept.
     */
    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'viewed_at' => 'immutable_datetime',
        ];
    }

    /**
     * The signed-in viewer, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DiamondEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/**
 * A free Diamond event set by the team in Filament (Toko & Diamond > Event Diamond gratis): a mentee claims the
 * reward once, in the places the team picked, while the event runs. Changing the reward or the places takes the
 * approval back (DiamondEventService), so free Diamond never goes out without a second approver.
 *
 * @property int $id
 * @property string $title
 * @property string|null $body
 * @property int $reward Diamond per mentee.
 * @property list<string> $places Where it shows (DiamondEventServiceInterface::PLACES).
 * @property int|null $max_claims Total claims across mentees (null = no cap).
 * @property bool $is_active
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property int|null $created_by
 * @property int|null $approved_by
 * @property CarbonImmutable|null $approved_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $creator
 * @property-read User|null $approver
 */
#[Fillable(['title', 'body', 'reward', 'places', 'max_claims', 'is_active', 'starts_at', 'ends_at', 'created_by'])]
class DiamondEvent extends Model
{
    /** @use HasFactory<DiamondEventFactory> */
    use HasFactory;

    /**
     * Cache key of the approved, active rows (DiamondEventService::live()).
     */
    public const CACHE_KEY = 'diamond_events:active';

    /**
     * Take the approval back when the reward, the cap, the places or the window change.
     */
    protected static function booted(): void
    {
        static::saving(function (DiamondEvent $event): void {
            if ($event->exists && $event->isDirty(['reward', 'max_claims', 'places', 'starts_at', 'ends_at'])) {
                $event->approved_by = null;
                $event->approved_at = null;
            }
        });
        static::saved(fn (): bool => Cache::forget(self::CACHE_KEY));
        static::deleted(fn (): bool => Cache::forget(self::CACHE_KEY));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reward' => 'integer',
            'places' => 'array',
            'max_claims' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
        ];
    }

    /**
     * Scope to the approved events running right now.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $now = CarbonImmutable::now();

        $query->where('is_active', true)
            ->whereNotNull('approved_at')
            ->where(fn (Builder $inner) => $inner->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $inner) => $inner->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    /**
     * Ledger reference of one mentee's claim (CoinService, unique per user).
     */
    public function claimReference(): string
    {
        return 'diamond_event:'.$this->id;
    }

    /**
     * The admin who made the event.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The admin who approved it.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

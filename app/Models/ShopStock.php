<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stock of one limited Diamond shop item (keputusan Farhan 2026-12-09): paid event seats and private coaching slots.
 * The team opens or closes it and sets the seats left in Filament (Toko & Diamond > Event berbayar & Coaching);
 * DiamondShopService takes one seat under a row lock when a mentee redeems it. Prices stay in Pengaturan Situs.
 *
 * @property int $id
 * @property string $item Key of config('coins.shop').
 * @property bool $is_open Whether mentees may redeem it now.
 * @property int|null $stock Seats left, null = unlimited.
 * @property string|null $label Short batch label shown to mentees ("Batch Januari", "Kelas Esai 20 Des").
 * @property int|null $event_id Event the seat registers the mentee for.
 * @property CarbonImmutable|null $closes_at Redemption closes after this moment.
 * @property int|null $updated_by Admin who changed it last.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Event|null $event
 */
#[Fillable(['item', 'is_open', 'stock', 'label', 'event_id', 'closes_at', 'updated_by'])]
class ShopStock extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'stock' => 'integer',
            'closes_at' => 'immutable_datetime',
        ];
    }

    /**
     * The event a seat registers the mentee for.
     *
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Whether a mentee may redeem it right now (open, before closes_at, seats left).
     */
    public function isAvailable(): bool
    {
        return $this->is_open
            && ($this->closes_at === null || $this->closes_at->isFuture())
            && ($this->stock === null || $this->stock > 0);
    }

    /**
     * Title of the shop item from config (Pengaturan Situs), or its key.
     */
    public function itemTitle(): string
    {
        return (string) __((string) config('coins.shop.'.$this->item.'.title', $this->item));
    }
}

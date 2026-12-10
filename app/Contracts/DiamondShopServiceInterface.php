<?php

namespace App\Contracts;

use App\Models\DiamondRedemption;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Diamond shop (revisi 2026-12-08): extra services bought with Diamond (config('coins.shop')). Prices are read from
 * config on the server only; the browser just names the item.
 */
interface DiamondShopServiceInterface
{
    /**
     * Items for sale. Limited items (shop_stocks, keputusan Farhan 2026-12-09) carry their seats left, batch label,
     * event and closing time; a closed, sold-out or past-closing item is locked.
     *
     * @return list<array{key: string, title: string, description: string, cost: int, type: string, icon: string, locked: bool, stock: int|null, label: string|null, event_url: string|null, sold_out: bool}>
     */
    public function items(): array;

    /**
     * Buy one item: spend the Diamond and apply it (AI bonus now, or a request for the team). A limited item takes one
     * seat under the shop_stocks row lock and, when it belongs to an event, registers the mentee for it.
     *
     * @throws ValidationException When the item is unknown, closed, sold out, or the balance is too low.
     */
    public function redeem(User $user, string $key): DiamondRedemption;

    /**
     * The mentee's latest redemptions, newest first.
     *
     * @return Collection<int, DiamondRedemption>
     */
    public function history(User $user, int $limit = 5): Collection;
}

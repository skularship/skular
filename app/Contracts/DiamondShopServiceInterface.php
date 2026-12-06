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
     * Items for sale.
     *
     * @return list<array{key: string, title: string, description: string, cost: int, type: string, icon: string, locked: bool}>
     */
    public function items(): array;

    /**
     * Buy one item: spend the Diamond and apply it (AI bonus now, or a request for the team).
     *
     * @throws ValidationException When the item is unknown or the balance is too low.
     */
    public function redeem(User $user, string $key): DiamondRedemption;

    /**
     * The mentee's latest redemptions, newest first.
     *
     * @return Collection<int, DiamondRedemption>
     */
    public function history(User $user, int $limit = 5): Collection;
}

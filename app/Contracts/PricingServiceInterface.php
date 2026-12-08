<?php

namespace App\Contracts;

use App\Data\PriceQuote;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Single source for Premium prices. Landing, /premium, dashboard and checkout
 * all read from here so a price can never differ between screens.
 */
interface PricingServiceInterface
{
    /**
     * Get the quotes of every active plan, keyed by product code, shortest plan first.
     *
     * @return Collection<string, PriceQuote>
     */
    public function quotes(): Collection;

    /**
     * Get the quote of one plan, or null when it does not exist or is not for sale.
     */
    public function quote(string $code): ?PriceQuote;

    /**
     * Get the active product for a code, or null.
     */
    public function product(string $code): ?Product;

    /**
     * Get the active Koin Skular packs (products with coin_amount), cheapest first.
     *
     * @return Collection<int, Product>
     */
    public function coinPacks(): Collection;

    /**
     * Price a hand-picked amount of Diamond with the volume discount (config coins.custom), or null when the custom
     * amount is switched off or out of range.
     *
     * @return array{diamonds: int, price: int, normal_price: int, discount_percent: int}|null
     */
    public function coinQuote(int $diamonds): ?array;

    /**
     * Get the custom-amount settings the Toko slider needs (same numbers the server prices with).
     *
     * @return array{enabled: bool, min: int, max: int, rate: float, round_to: int, tiers: list<array{from: int, discount: int}>, presets: list<int>}
     */
    public function coinCustomSettings(): array;

    /**
     * The lowest amount a Pro order may reach after every stacked discount (keputusan Farhan 2026-12-08,
     * config('pricing.min_pro_price')); never above the plan price itself.
     *
     * @param  int  $base_amount  The plan price before discounts.
     * @return int The floor in rupiah.
     */
    public function proFloor(int $base_amount): int;
}

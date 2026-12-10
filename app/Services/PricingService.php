<?php

namespace App\Services;

use App\Contracts\PricingServiceInterface;
use App\Data\PriceQuote;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Computes Premium prices from the products table and config('pricing').
 *
 * While the launching promo runs, the struck-through price is the normal price
 * (Rp149.000 for 12 months). After it ends, the reference is the 1-month price
 * times the months (Rp600.000), so every struck-through price can be proven.
 */
class PricingService implements PricingServiceInterface
{
    /**
     * Get the quotes of every active plan, keyed by product code, shortest plan first.
     *
     * @return Collection<string, PriceQuote>
     */
    public function quotes(): Collection
    {
        $products = Product::query()
            ->where('is_active', true)
            ->whereNull('coin_amount')
            ->orderBy('duration_days')
            ->get();

        $monthly_base = $products->firstWhere('duration_days', 30);
        $until = $this->launchingUntil();

        return $products->mapWithKeys(
            fn (Product $product): array => [$product->code => $this->build($product, $monthly_base, $until)],
        );
    }

    /**
     * Get the quote of one plan, or null when it does not exist or is not for sale.
     */
    public function quote(string $code): ?PriceQuote
    {
        return $this->quotes()->get($code);
    }

    /**
     * {@inheritDoc}
     */
    public function proFloor(int $base_amount): int
    {
        return max(0, min($base_amount, (int) config('pricing.min_pro_price', 25000)));
    }

    /**
     * Get the active product for a code, or null.
     */
    public function product(string $code): ?Product
    {
        return Product::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Get the active Koin Skular packs, cheapest first.
     *
     * @return Collection<int, Product>
     */
    public function coinPacks(): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->whereNotNull('coin_amount')
            ->where('code', '!=', (string) config('coins.custom.product_code', 'diamond_custom'))
            ->orderBy('price_normal')
            ->get();
    }

    /**
     * {@inheritDoc}
     */
    public function coinQuote(int $diamonds): ?array
    {
        $settings = $this->coinCustomSettings();

        if (! $settings['enabled'] || $diamonds < $settings['min'] || $diamonds > $settings['max']) {
            return null;
        }

        $discount = 0;

        foreach ($settings['tiers'] as $tier) {
            if ($diamonds >= $tier['from']) {
                $discount = max($discount, $tier['discount']);
            }
        }

        $round = static fn (float $value): int => (int) (ceil(round($value, 4) / $settings['round_to']) * $settings['round_to']);

        return [
            'diamonds' => $diamonds,
            'price' => $round($diamonds * $settings['rate'] * (100 - $discount) / 100),
            'normal_price' => $round($diamonds * $settings['rate']),
            'discount_percent' => $discount,
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function coinCustomSettings(): array
    {
        $tiers = array_values(collect((array) config('coins.custom.tiers', []))
            ->filter(fn (mixed $tier): bool => is_array($tier) && is_numeric($tier['from'] ?? null) && is_numeric($tier['discount'] ?? null))
            ->map(fn (array $tier): array => ['from' => max(1, (int) $tier['from']), 'discount' => min(90, max(0, (int) $tier['discount']))])
            ->sortBy('from')
            ->all());

        $min = max(1, (int) config('coins.custom.min', 74));
        $max = max($min, (int) config('coins.custom.max', 15000));
        $rate = (float) config('coins.rate_idr', 67.5);
        $product = $this->product((string) config('coins.custom.product_code', 'diamond_custom'));

        return [
            'enabled' => (bool) config('coins.custom.enabled', false) && $rate > 0 && $product !== null,
            'min' => $min,
            'max' => $max,
            'rate' => $rate,
            'round_to' => max(1, (int) config('coins.custom.round_to', 100)),
            'tiers' => $tiers,
            'presets' => array_values(collect((array) config('coins.custom.presets', []))
                ->map(fn (mixed $value): int => (int) $value)
                ->filter(fn (int $value): bool => $value >= $min && $value <= $max)
                ->all()),
        ];
    }

    /**
     * Get the end of the launching promo when it is still running.
     */
    private function launchingUntil(): ?CarbonImmutable
    {
        $raw = config('pricing.launching_until');

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        try {
            $until = CarbonImmutable::parse($raw);
        } catch (Throwable) {
            return null;
        }

        return $until->isFuture() ? $until : null;
    }

    /**
     * Build the quote of one product.
     */
    private function build(Product $product, ?Product $monthly_base, ?CarbonImmutable $until): PriceQuote
    {
        $is_launching = $product->price_launching !== null && $until instanceof CarbonImmutable;
        $amount = $is_launching ? (int) $product->price_launching : $product->price_normal;
        $months = $product->months();

        $reference = match (true) {
            $is_launching => $product->price_normal,
            $months > 1 && $monthly_base instanceof Product => $monthly_base->price_normal * $months,
            default => null,
        };

        $has_strike = $reference !== null && $reference > $amount;

        return new PriceQuote(
            code: $product->code,
            name: $product->name,
            months: $months,
            amount: $amount,
            monthly: (int) round($amount / $months),
            strike_total: $has_strike ? $reference : null,
            strike_monthly: $has_strike ? (int) round($reference / $months) : null,
            saving_percent: $has_strike ? (int) round((1 - $amount / $reference) * 100) : null,
            is_launching: $is_launching,
            launching_until: $is_launching ? $until : null,
        );
    }
}

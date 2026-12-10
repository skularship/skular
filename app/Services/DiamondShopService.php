<?php

namespace App\Services;

use App\Contracts\CoinServiceInterface;
use App\Contracts\DiamondShopServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Enums\EventRegistrationStatus;
use App\Models\DiamondRedemption;
use App\Models\EventRegistration;
use App\Models\JourneyAiUsage;
use App\Models\ShopStock;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sells extra services for Diamond (revisi 2026-12-08). The spend, the redemption row and the effect (extra AI help
 * for today) happen in one transaction; the wallet debit locks the user row, so two clicks cannot spend twice
 * beyond the balance. Requests (private event seat, coaching) stay pending until the team handles them in Filament.
 */
class DiamondShopService implements DiamondShopServiceInterface
{
    /**
     * @param  CoinServiceInterface  $coins  Diamond wallet.
     */
    public function __construct(private readonly CoinServiceInterface $coins) {}

    /**
     * {@inheritDoc}
     */
    public function items(): array
    {
        $items = [];
        $stocks = ShopStock::query()->with('event:id,slug,title')->get()->keyBy('item');

        foreach ((array) config('coins.shop', []) as $key => $item) {
            if (! is_array($item) || (int) ($item['cost'] ?? 0) <= 0) {
                continue;
            }

            $stock = $stocks->get((string) $key);

            $items[] = [
                'key' => (string) $key,
                'title' => __((string) ($item['title'] ?? $key)),
                'description' => __((string) ($item['description'] ?? '')),
                'cost' => (int) $item['cost'],
                'type' => (string) ($item['type'] ?? 'request'),
                'icon' => (string) ($item['icon'] ?? 'gift'),
                // Keputusan Farhan 2026-12-09: a limited item is open only while the team keeps it open with seats left.
                'locked' => $stock instanceof ShopStock ? ! $stock->isAvailable() : (bool) ($item['locked'] ?? false),
                'stock' => $stock instanceof ShopStock && $stock->is_open ? $stock->stock : null,
                'label' => $stock instanceof ShopStock && $stock->is_open ? $stock->label : null,
                'event_url' => $stock instanceof ShopStock && $stock->is_open && $stock->event !== null ? route('events.show', $stock->event) : null,
                'sold_out' => $stock instanceof ShopStock && $stock->is_open && $stock->stock !== null && $stock->stock <= 0,
            ];
        }

        return $items;
    }

    /**
     * {@inheritDoc}
     */
    public function redeem(User $user, string $key): DiamondRedemption
    {
        $item = collect($this->items())->firstWhere('key', $key);

        if ($item === null) {
            throw ValidationException::withMessages(['shop' => __('Barang ini sudah nggak dijual.')]);
        }

        if ($item['sold_out']) {
            throw ValidationException::withMessages(['shop' => __('Yah, kursinya sudah habis. Pantau lagi batch berikutnya ya.')]);
        }

        if ($item['locked']) {
            throw ValidationException::withMessages(['shop' => __('Segera hadir. Belum bisa ditukar ya.')]);
        }

        // Revisi 2026-12-06: Pro pays less (EntitlementService::diamondPrice()).
        $item['cost'] = app(EntitlementServiceInterface::class)->diamondPrice($user, (int) $item['cost']);

        return DB::transaction(function () use ($user, $item): DiamondRedemption {
            // Limited item: take one seat under the row lock, so two mentees never get the last seat.
            $stock = ShopStock::query()->where('item', $item['key'])->lockForUpdate()->first();

            if ($stock instanceof ShopStock) {
                if (! $stock->isAvailable()) {
                    throw ValidationException::withMessages(['shop' => __('Yah, kursinya sudah habis. Pantau lagi batch berikutnya ya.')]);
                }

                if ($stock->stock !== null) {
                    $stock->decrement('stock');
                }
            }

            $redemption = DiamondRedemption::query()->create([
                'user_id' => $user->id,
                'item' => $item['key'],
                'cost' => $item['cost'],
                'status' => $item['type'] === 'ai_quota' ? DiamondRedemption::STATUS_DONE : DiamondRedemption::STATUS_PENDING,
                'handled_at' => $item['type'] === 'ai_quota' ? now() : null,
            ]);

            // Throws (and rolls the row back) when the balance is too low.
            $this->coins->debit($user, $item['cost'], 'shop', 'shop:'.$redemption->id);

            if ($stock instanceof ShopStock && $stock->event_id !== null) {
                EventRegistration::query()->updateOrCreate(
                    ['event_id' => $stock->event_id, 'user_id' => $user->id],
                    ['status' => EventRegistrationStatus::Registered],
                );
            }

            if ($item['type'] === 'ai_quota') {
                $usage = JourneyAiUsage::query()->firstOrCreate(
                    ['user_id' => $user->id, 'usage_date' => now()->startOfDay()],
                    ['used' => 0],
                );

                JourneyAiUsage::query()->whereKey($usage->getKey())->lockForUpdate()->firstOrFail()
                    ->increment('bonus', max(1, (int) config('coins.shop.'.$item['key'].'.amount', 5)));
            }

            return $redemption;
        });
    }

    /**
     * {@inheritDoc}
     */
    public function history(User $user, int $limit = 5): Collection
    {
        return DiamondRedemption::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}

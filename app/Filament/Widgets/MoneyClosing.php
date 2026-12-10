<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\Rupiah;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Uang & closing" on the CEO view (keputusan Farhan 2026-12-08: Pro Rp150 rb with stacked discounts, closing target
 * Rp25-75 rb, "kepercayaan dulu"): revenue of the last 30 days split Pro / Diamond, the average Pro closing price and
 * how many Pro sales closed inside the target, unique buyers. Paid orders only; amounts are before the Midtrans fee.
 */
class MoneyClosing extends StatsOverviewWidget
{
    protected static ?int $sort = -16;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Uang & closing (30 hari)';

    /**
     * Money figures: admins who may read orders, while the shop is on.
     */
    public static function canView(): bool
    {
        return (bool) config('pricing.enabled') && OrderResource::canViewAny();
    }

    /**
     * Build the money numbers from paid orders.
     *
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $paid = fn (): Builder => Order::query()
            ->where('status', OrderStatus::Paid)
            ->where('paid_at', '>=', now()->subDays(30));
        // A Pro plan has no Diamond amount on the order or the product; every other paid order is a Diamond top-up.
        $is_pro = fn (Builder $query): Builder => $query->whereNull('coin_amount')
            ->whereHas('product', fn (Builder $product): Builder => $product->where(fn (Builder $inner): Builder => $inner->whereNull('coin_amount')->orWhere('coin_amount', 0)));
        $is_diamond = fn (Builder $query): Builder => $query->where(fn (Builder $inner): Builder => $inner->whereNotNull('coin_amount')
            ->orWhereHas('product', fn (Builder $product): Builder => $product->where('coin_amount', '>', 0)));

        $pro = $is_pro($paid());
        $pro_count = (clone $pro)->count();
        $pro_revenue = (int) (clone $pro)->sum('amount');
        $diamond_revenue = (int) $is_diamond($paid())->sum('amount');
        $average = $pro_count > 0 ? (int) round($pro_revenue / $pro_count) : 0;

        $low = 25000;
        $high = 75000;
        $in_target = (clone $pro)->whereBetween('amount', [$low, $high])->count();
        $share = $pro_count > 0 ? (int) round($in_target / $pro_count * 100) : 0;
        $buyers = $paid()->distinct('user_id')->count('user_id');

        return [
            Stat::make('Pendapatan', Rupiah::format($pro_revenue + $diamond_revenue))
                ->description('Pro '.Rupiah::format($pro_revenue).' · Diamond '.Rupiah::format($diamond_revenue).' (sebelum biaya Midtrans)')
                ->color('success'),
            Stat::make('Harga closing Pro rata-rata', $pro_count > 0 ? Rupiah::format($average) : '-')
                ->description('Target Rp25-75 rb')
                ->color($pro_count === 0 ? 'gray' : ($average >= $low && $average <= $high ? 'success' : 'warning'))
                ->extraAttributes(['data-test' => 'money-average-closing']),
            Stat::make('Closing dalam target', $pro_count > 0 ? $share.'%' : '-')
                ->description($in_target.' dari '.$pro_count.' penjualan Pro'),
            Stat::make('Pembeli unik', (string) $buyers),
        ];
    }
}

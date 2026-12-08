<?php

namespace App\Filament\Widgets;

use App\Contracts\ScholarshipDataHealthServiceInterface;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Kesehatan data beasiswa (data beasiswa 2026-12-08), on top of the Beasiswa list: how many open scholarships are
 * complete enough for accurate matching, and per check how many are filled. Red under 80%.
 */
class ScholarshipDataHealth extends StatsOverviewWidget
{
    protected ?string $heading = 'Kesehatan data beasiswa (yang dibuka)';

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * Same audience as the Beasiswa list.
     */
    public static function canView(): bool
    {
        return ScholarshipResource::canViewAny();
    }

    /**
     * One card for the whole database, then one per check.
     *
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $summary = app(ScholarshipDataHealthServiceInterface::class)->summary();
        $total = $summary['total'];
        $complete_percent = $total === 0 ? 0 : (int) round($summary['complete'] / $total * 100);

        $stats = [
            Stat::make('Lengkap untuk pencocokan', "{$summary['complete']} / {$total}")
                ->description("{$complete_percent}% beasiswa. Sisanya diriset AI tiap malam.")
                ->color($complete_percent >= 80 ? 'success' : 'danger'),
        ];

        foreach ($summary['checks'] as $check) {
            $stats[] = Stat::make($check['label'], $check['percent'].'%')
                ->description("{$check['filled']} dari {$total} beasiswa")
                ->color($check['percent'] >= 80 ? 'success' : ($check['percent'] >= 50 ? 'warning' : 'danger'));
        }

        return $stats;
    }
}

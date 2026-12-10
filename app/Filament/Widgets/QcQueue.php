<?php

namespace App\Filament\Widgets;

use App\Contracts\TeamDashboardServiceInterface;
use App\Filament\Resources\ScholarshipInfoReports\ScholarshipInfoReportResource;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use Filament\Widgets\Widget;

/**
 * "Antrean QC" on the Konten view (P2 2026-12-08, objektif 6, for Aqilah): AI-written stages and berkas not checked yet,
 * open info reports, and the most chosen scholarships with unchecked data first (KPI kesesuaian langkah >= 80%).
 */
class QcQueue extends Widget
{
    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.qc-queue';

    /**
     * Whoever may open the scholarship catalog.
     */
    public static function canView(): bool
    {
        return ScholarshipResource::canViewAny();
    }

    /**
     * View data.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $queue = app(TeamDashboardServiceInterface::class)->qcQueue(5);

        return [
            ...$queue,
            'popular' => array_map(fn (array $row): array => [...$row, 'url' => ScholarshipResource::getUrl('edit', ['record' => $row['id']])], $queue['popular']),
            'reports_url' => ScholarshipInfoReportResource::canViewAny() ? ScholarshipInfoReportResource::getUrl('index') : null,
        ];
    }
}

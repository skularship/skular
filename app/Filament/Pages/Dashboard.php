<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\ActionInbox;
use App\Filament\Widgets\ContentReadiness;
use App\Filament\Widgets\CurriculumOverview;
use App\Filament\Widgets\IssueBoard;
use App\Filament\Widgets\JourneyProgress;
use App\Filament\Widgets\MenteeBehavior;
use App\Filament\Widgets\MenteeFunnel;
use App\Filament\Widgets\ModuleFeedbackSummary;
use App\Filament\Widgets\ScholarshipInterest;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\UserTrend;
use App\Filament\Widgets\WeeklyInsight;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Contracts\Support\Htmlable;

/**
 * "Dasbor", the CEO dashboard (revisi 2026-12-06, malam: CEO and technical views split). Numbers and charts only, in
 * reading order: Ringkasan (WeeklyInsight), Grafik pengguna (UserTrend: pendaftar, DAU, pembelian, kunjungan with a
 * day drill-down), Perilaku & retensi (MenteeBehavior, folded), Keluhan & kebutuhan (IssueBoard, folded), then
 * "Perlu ditindak" (ActionInbox). Shortcuts, operational widgets and technical problems live on Operational
 * ("Operasional & teknis"). Module-era widgets stay off both pages.
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dasbor';

    /**
     * Widgets kept off the dashboards: the old module curriculum, or replaced by WeeklyInsight.
     *
     * @var list<class-string>
     */
    public const RETIRED_WIDGETS = [
        StatsOverview::class,
        CurriculumOverview::class,
        ContentReadiness::class,
        ModuleFeedbackSummary::class,
        MenteeFunnel::class,
        JourneyProgress::class,
    ];

    /**
     * Get the dashboard subheading.
     *
     * @return string|null Subheading text.
     */
    public function getSubheading(): string|Htmlable|null
    {
        return null;
    }

    /**
     * The CEO widgets, top to bottom; each one checks its own access.
     *
     * @return array<class-string|WidgetConfiguration>
     */
    public function getWidgets(): array
    {
        // Revisi 2026-12-07 (Farhan): only what the CEO acts on here. Charts, behaviour and complaints live in
        // dashboard.skularship.com (menu "Insight lengkap"); the widget classes stay for that sync and their tests.
        return [WeeklyInsight::class, ScholarshipInterest::class, ActionInbox::class];
    }

    /**
     * One column: every widget spans the page.
     *
     * @return int|array<string, int|null>
     */
    public function getColumns(): int|array
    {
        return 1;
    }
}

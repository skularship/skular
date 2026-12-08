<?php

namespace App\Filament\Pages;

use App\Enums\AdminRole;
use App\Filament\Widgets\ActionInbox;
use App\Filament\Widgets\AiHealth;
use App\Filament\Widgets\ContentReadiness;
use App\Filament\Widgets\CurriculumOverview;
use App\Filament\Widgets\IssueBoard;
use App\Filament\Widgets\JourneyProgress;
use App\Filament\Widgets\MenteeBehavior;
use App\Filament\Widgets\MenteeFunnel;
use App\Filament\Widgets\ModuleFeedbackSummary;
use App\Filament\Widgets\PaymentStats;
use App\Filament\Widgets\QcQueue;
use App\Filament\Widgets\ScholarshipDataHealth;
use App\Filament\Widgets\ScholarshipInterest;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\StepHealth;
use App\Filament\Widgets\TechHealth;
use App\Filament\Widgets\UserTrend;
use App\Filament\Widgets\WeeklyInsight;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;

/**
 * "Dasbor", the CEO dashboard (revisi 2026-12-06, malam: CEO and technical views split). Numbers and charts only, in
 * reading order: Ringkasan (WeeklyInsight), Grafik pengguna (UserTrend: pendaftar, DAU, pembelian, kunjungan with a
 * day drill-down), Perilaku & retensi (MenteeBehavior, folded), Keluhan & kebutuhan (IssueBoard, folded), then
 * "Perlu ditindak" (ActionInbox). Shortcuts, operational widgets and technical problems live on Operational
 * ("Operasional & teknis"). Module-era widgets stay off both pages.
 *
 * P2 2026-12-08 (objektif 6 "dashboard per role"): three views on the same page, switched with the header buttons
 * (?tampilan=): CEO (Farhan: angka inti + langkah terburuk), Teknis (Rafi: AI gagal, error, sinkron, pembayaran) and
 * Konten (Aqilah: antrean QC, kesehatan data, langkah membingungkan). The default follows the admin's role.
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dasbor';

    /**
     * Views and who may open them.
     *
     * @var array<string, array{label: string, roles: list<string>}>
     */
    public const VIEWS = [
        'ceo' => ['label' => 'CEO', 'roles' => [AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value]],
        'teknis' => ['label' => 'Teknis', 'roles' => [AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value]],
        'konten' => ['label' => 'Konten & QC', 'roles' => [AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value, AdminRole::AdminProduct->value, AdminRole::StaffDivisi->value, AdminRole::StaffModul->value]],
    ];

    /**
     * The shown view (ceo | teknis | konten); empty = the default of the admin's role.
     */
    #[Url(as: 'tampilan')]
    public string $tampilan = '';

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
        return match ($this->currentView()) {
            'teknis' => [AiHealth::class, TechHealth::class, PaymentStats::class],
            'konten' => [ActionInbox::class, QcQueue::class, StepHealth::class, ScholarshipDataHealth::class],
            default => [WeeklyInsight::class, StepHealth::class, ScholarshipInterest::class, ActionInbox::class],
        };
    }

    /**
     * The view to show: the requested one when the admin may open it, else the first one their role may open.
     *
     * @return string ceo | teknis | konten.
     */
    public function currentView(): string
    {
        $allowed = $this->allowedViews();

        if (in_array($this->tampilan, $allowed, true)) {
            return $this->tampilan;
        }

        return $allowed[0] ?? 'konten';
    }

    /**
     * Header buttons to switch view; only when the admin may open more than one.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $allowed = $this->allowedViews();

        if (count($allowed) < 2) {
            return [];
        }

        $current = $this->currentView();

        return array_map(fn (string $view): Action => Action::make("view_{$view}")
            ->label(self::VIEWS[$view]['label'])
            ->color($view === $current ? 'primary' : 'gray')
            ->outlined($view !== $current)
            ->extraAttributes(['data-test' => "dashboard-view-{$view}"])
            ->action(function () use ($view): void {
                $this->tampilan = $view;
            }), $allowed);
    }

    /**
     * Views the signed-in admin may open, in VIEWS order.
     *
     * @return list<string>
     */
    private function allowedViews(): array
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return [];
        }

        $views = [];

        foreach (self::VIEWS as $view => $definition) {
            if ($user->hasAnyRole($definition['roles'])) {
                $views[] = $view;
            }
        }

        return $views;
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

<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Scholarships\ScholarshipResource;
use App\Filament\Widgets\ActionInbox;
use App\Filament\Widgets\AiHealth;
use App\Filament\Widgets\ContentReadiness;
use App\Filament\Widgets\CurriculumOverview;
use App\Filament\Widgets\FixToday;
use App\Filament\Widgets\IssueBoard;
use App\Filament\Widgets\JourneyProgress;
use App\Filament\Widgets\MenteeBehavior;
use App\Filament\Widgets\MenteeFunnel;
use App\Filament\Widgets\MenteeProfileInsight;
use App\Filament\Widgets\MenteeVoice;
use App\Filament\Widgets\ModuleFeedbackSummary;
use App\Filament\Widgets\MoneyClosing;
use App\Filament\Widgets\PaymentStats;
use App\Filament\Widgets\PracticeGameInsights;
use App\Filament\Widgets\ProfileInsight;
use App\Filament\Widgets\QcQueue;
use App\Filament\Widgets\ScholarshipDataHealth;
use App\Filament\Widgets\ScholarshipInterest;
use App\Filament\Widgets\ScholarshipStepCompletion;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\StepHealth;
use App\Filament\Widgets\TechHealth;
use App\Filament\Widgets\UserTrend;
use App\Filament\Widgets\WeeklyInsight;
use App\Models\User;
use App\Support\AdminFocus;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;

/**
 * "Dasbor", the CEO dashboard (revisi 2026-12-06, malam: CEO and technical views split). Numbers and charts only, in
 * reading order: Ringkasan (WeeklyInsight), Peminat beasiswa (ScholarshipInterest), Langkah per beasiswa
 * (ScholarshipStepProgress), Profil mentee (MenteeProfileInsight), Perilaku & retensi (MenteeBehavior), then
 * "Perlu ditindak" (ActionInbox); the folded ones open on click. Shortcuts, operational widgets and technical problems live on Operational
 * ("Operasional & teknis"). Module-era widgets stay off both pages.
 *
 * P2 2026-12-08 (objektif 6 "dashboard per role"): three views on the same page, switched with the header buttons
 * (?tampilan=): CEO (Farhan: angka inti + langkah terburuk), Teknis (Rafi: AI gagal, error, sinkron, pembayaran) and
 * Konten (Aqilah: antrean QC, kesehatan data, langkah membingungkan). The default follows the admin's role.
 * Revisi 2026-12-08 (keputusan Farhan "menu ikut tampilan"): the chosen view also narrows the left menu
 * (AdminFocus, FocusedNavigationManager).
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dasbor';

    /**
     * Views, who may open them and the menu groups each shows (single source: AdminFocus).
     *
     * @var array<string, array{label: string, roles: list<string>, groups: list<string>}>
     */
    public const VIEWS = AdminFocus::VIEWS;

    /**
     * The shown view (ceo | teknis | konten); empty = the default of the admin's role.
     */
    #[Url(as: 'tampilan')]
    public string $tampilan = '';

    /**
     * Revisi 2026-12-10 (Farhan: "dashboard admin lebih simpel tapi informatif"): the CEO view shows the essentials
     * first; the deeper analysis widgets open with "Analisis lengkap" (?lengkap=1).
     */
    #[Url(as: 'lengkap')]
    public bool $full = false;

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
        // Keputusan Farhan 2026-12-08 malam: /admin is the only dashboard (dashboard.skularship.com is retired), so the
        // CEO view carries the numbers, money, charts, behaviour and complaints again.
        return match ($this->currentView()) {
            // Objektif 3 (keputusan Farhan 2026-12-08): "Perlu diperbaiki hari ini" opens every view.
            'teknis' => [FixToday::class, AiHealth::class, TechHealth::class, PaymentStats::class],
            // Keputusan Farhan 2026-12-10: "Suara mentee" sums up the short feedback and what mentees ask the mentor.
            'konten' => [FixToday::class, ActionInbox::class, QcQueue::class, StepHealth::class, MenteeVoice::class, PracticeGameInsights::class, ScholarshipStepCompletion::class, ScholarshipDataHealth::class],
            default => $this->full
                ? [FixToday::class, WeeklyInsight::class, MoneyClosing::class, UserTrend::class, StepHealth::class, MenteeVoice::class, ScholarshipStepCompletion::class, ScholarshipInterest::class, ProfileInsight::class, MenteeBehavior::class, PracticeGameInsights::class, IssueBoard::class, ActionInbox::class]
                : [FixToday::class, WeeklyInsight::class, MoneyClosing::class, UserTrend::class, StepHealth::class, MenteeVoice::class, ScholarshipInterest::class, MenteeBehavior::class, PracticeGameInsights::class, IssueBoard::class, ActionInbox::class],
        };
    }

    /**
     * The view to show: the requested one when the admin may open it, else the first one their role may open.
     *
     * @return string ceo | teknis | konten.
     */
    public function currentView(): string
    {
        $user = Auth::user();

        return AdminFocus::current($user instanceof User ? $user : null, $this->tampilan !== '' ? $this->tampilan : null);
    }

    /**
     * Header buttons to switch view; only when the admin may open more than one.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $allowed = $this->allowedViews();
        $current = $this->currentView();

        $views = count($allowed) < 2 ? [] : array_map(fn (string $view): Action => Action::make("view_{$view}")
            ->label(self::VIEWS[$view]['label'])
            ->color($view === $current ? 'primary' : 'gray')
            ->outlined($view !== $current)
            ->extraAttributes(['data-test' => "dashboard-view-{$view}"])
            // A full visit so the left menu follows the view too (AdminFocus remembers it in the session).
            ->url(static::getUrl(['tampilan' => $view])), $allowed);

        $extra = [];

        if ($current === 'ceo') {
            $extra[] = Action::make('toggle_full')
                ->label($this->full ? 'Ringkas' : 'Analisis lengkap')
                ->icon($this->full ? 'heroicon-o-arrows-pointing-in' : 'heroicon-o-arrows-pointing-out')
                ->color('gray')
                ->link()
                ->extraAttributes(['data-test' => 'dashboard-toggle-full'])
                ->url(static::getUrl(array_filter(['tampilan' => $this->tampilan !== '' ? $this->tampilan : null, 'lengkap' => $this->full ? null : 1])));
        }

        // Revisi 2026-12-10: the scholarship database (info + steps) one click away.
        if (ScholarshipResource::canViewAny()) {
            $extra[] = Action::make('open_scholarships')
                ->label('Beasiswa')
                ->icon('heroicon-o-academic-cap')
                ->color('gray')
                ->link()
                ->extraAttributes(['data-test' => 'dashboard-open-scholarships'])
                ->url(ScholarshipResource::getUrl('index'));
        }

        return [...$extra, ...$views];
    }

    /**
     * Views the signed-in admin may open, in VIEWS order.
     *
     * @return list<string>
     */
    private function allowedViews(): array
    {
        $user = Auth::user();

        return AdminFocus::views($user instanceof User ? $user : null);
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

<?php

namespace App\Filament\Widgets;

use App\Contracts\DashboardInsightsServiceInterface;
use App\Filament\Pages\BehaviorAnalytics;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Users\UserResource;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * "Ringkasan minggu ini" (revisi 2026-12-06), the first thing on the admin dashboard, read like the CEO view of
 * skular-dashboard: one sentence, four numbers that move Skular (7 days vs the 7 before, click one for its 8-week
 * trend), then the current mentee path of recent sign-ups with the step where most of them stop. Money numbers only
 * for admins who may read orders while Toko is on. Data from DashboardInsightsServiceInterface.
 */
class WeeklyInsight extends Widget
{
    protected static ?int $sort = -20;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.weekly-insight';

    /**
     * KPI whose 8-week trend is drawn.
     */
    public string $focus = 'signups';

    /**
     * Sign-up window of the mentee path, in days (7, 30 or 90).
     */
    public int $days = 30;

    /**
     * Only admins who may list mentees see behaviour numbers.
     */
    public static function canView(): bool
    {
        return UserResource::canViewAny();
    }

    /**
     * Switch the trend to another KPI.
     *
     * @param  string  $key  KPI key from the tiles.
     */
    public function focusOn(string $key): void
    {
        $this->focus = in_array($key, array_column($this->kpis(), 'key'), true) ? $key : 'signups';
    }

    /**
     * Keep the window to the offered ranges.
     */
    public function updatedDays(): void
    {
        $this->days = in_array($this->days, [7, 30, 90], true) ? $this->days : 30;
    }

    /**
     * Pass the headline, KPIs, trend and path to the view.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $insights = app(DashboardInsightsServiceInterface::class);
        $kpis = $this->kpis();
        $path = $insights->path($this->days, $this->withMoney());
        $focused = collect($kpis)->firstWhere('key', $this->focus) ?? $kpis[0];
        $hour = (int) now('Asia/Jakarta')->format('G');

        return [
            'greeting' => match (true) {
                $hour < 11 => 'Selamat pagi',
                $hour < 15 => 'Selamat siang',
                $hour < 19 => 'Selamat sore',
                default => 'Selamat malam',
            }.', '.(Auth::user()->name ?? 'Admin'),
            'headline' => $insights->headline($kpis, $path),
            'kpis' => $kpis,
            'focused' => $focused,
            'path' => $path,
            'behavior_url' => BehaviorAnalytics::canAccess() ? BehaviorAnalytics::getUrl() : null,
        ];
    }

    /**
     * KPIs the admin may see.
     *
     * @return list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}>
     */
    private function kpis(): array
    {
        return app(DashboardInsightsServiceInterface::class)->kpis($this->withMoney());
    }

    /**
     * Whether money numbers (buyers, revenue, "Bayar") are shown.
     */
    private function withMoney(): bool
    {
        return (bool) config('pricing.enabled') && OrderResource::canViewAny();
    }
}

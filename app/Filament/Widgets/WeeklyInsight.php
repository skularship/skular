<?php

namespace App\Filament\Widgets;

use App\Contracts\DashboardInsightsServiceInterface;
use App\Filament\Pages\BehaviorAnalytics;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Users\UserResource;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * "Ringkasan" (revisi 2026-12-06), the first thing on the admin dashboard, read like the CEO view of skular-dashboard:
 * an interactive calendar range (presets + two-month picker, default the last 7 days), one sentence, three totals side
 * by side (total pengguna, total pembeli, pengguna aktif mingguan), four numbers that move Skular in the range against
 * the range before (click one to open its trend; charts stay closed by default), then the mentee path of sign-ups in
 * the range with the step where most of them stop. Money numbers only for admins who may read orders while Toko is on.
 * Data from DashboardInsightsServiceInterface.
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
     * KPI whose trend is drawn; null = no chart open.
     */
    public ?string $focus = null;

    /**
     * First WIB date of the range (Y-m-d).
     */
    public string $from = '';

    /**
     * Last WIB date of the range (Y-m-d).
     */
    public string $to = '';

    /**
     * Only admins who may list mentees see behaviour numbers.
     */
    public static function canView(): bool
    {
        return UserResource::canViewAny();
    }

    /**
     * Start on the last 7 days.
     */
    public function mount(): void
    {
        $this->setRange('', '');
    }

    /**
     * Open the trend of a KPI, or close it when it is already open.
     *
     * @param  string  $key  KPI key from the tiles.
     */
    public function focusOn(string $key): void
    {
        if ($key === $this->focus) {
            $this->focus = null;

            return;
        }

        $this->focus = in_array($key, array_column($this->kpis(), 'key'), true) ? $key : 'signups';
    }

    /**
     * Apply a range from the calendar; the service clamps it (no future dates, at most a year).
     *
     * @param  string  $from  First WIB date (Y-m-d).
     * @param  string  $to  Last WIB date (Y-m-d).
     */
    public function setRange(string $from, string $to): void
    {
        [$this->from, $this->to] = app(DashboardInsightsServiceInterface::class)->range($from !== '' ? $from : null, $to !== '' ? $to : null);
    }

    /**
     * Keep a tampered range valid before rendering.
     */
    public function updated(): void
    {
        $this->setRange($this->from, $this->to);
    }

    /**
     * Pass the headline, KPIs, trend and path to the view.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $insights = app(DashboardInsightsServiceInterface::class);
        [$from, $to] = $insights->range($this->from !== '' ? $this->from : null, $this->to !== '' ? $this->to : null);
        $kpis = $this->kpis();
        $path = $insights->path($this->withMoney(), $from, $to);
        $focused = $this->focus === null ? null : collect($kpis)->firstWhere('key', $this->focus);
        $today = now('Asia/Jakarta')->toDateString();
        $is_last_week = $to === $today && $from === now('Asia/Jakarta')->subDays(6)->toDateString();
        $hour = (int) now('Asia/Jakarta')->format('G');

        return [
            'greeting' => match (true) {
                $hour < 11 => 'Selamat pagi',
                $hour < 15 => 'Selamat siang',
                $hour < 19 => 'Selamat sore',
                default => 'Selamat malam',
            }.', '.(Auth::user()->name ?? 'Admin'),
            'headline' => $insights->headline($kpis, $path, $is_last_week ? 'minggu ini' : 'di rentang ini'),
            'totals' => $insights->totals($this->withMoney(), $to),
            'kpis' => $kpis,
            'focused' => $focused,
            'from' => $from,
            'to' => $to,
            'today' => $today,
            'before' => $is_last_week ? 'minggu lalu' : 'periode sebelumnya',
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
        $insights = app(DashboardInsightsServiceInterface::class);
        [$from, $to] = $insights->range($this->from !== '' ? $this->from : null, $this->to !== '' ? $this->to : null);

        return $insights->kpis($this->withMoney(), $from, $to);
    }

    /**
     * Whether money numbers (buyers, revenue, "Bayar") are shown.
     */
    private function withMoney(): bool
    {
        return (bool) config('pricing.enabled') && OrderResource::canViewAny();
    }
}

<?php

namespace App\Filament\Widgets;

use App\Contracts\CeoDashboardServiceInterface;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Users\Pages\TrackUser;
use App\Filament\Resources\Users\UserResource;
use Filament\Widgets\Widget;
use Livewire\Attributes\Renderless;

/**
 * "Grafik pengguna" on the CEO dashboard (revisi 2026-12-06, malam), like the compare chart of skular-dashboard:
 * pendaftar, pengguna aktif harian (DAU), pembelian and kunjungan website per day, all ticked by default, grouped
 * per day/week/month with an automatic stepped scale. Clicking a point opens the numbers of that period next to the
 * period before, and for one day the pages, sources and active hours (fetched without re-rendering). Purchases only
 * for admins who may read orders while Toko is on. Data from CeoDashboardServiceInterface.
 *
 * Revisi 2026-12-10 (Farhan): a click on a point of Pendaftar / Pengguna aktif / Pembelian opens a pop-up with that
 * day per hour and who they are (linked to the mentee's track); pressing and dragging selects a range; unticking a
 * metric also hides its number tile. "Pengguna aktif" counts unique mentees, not those who signed up that day.
 */
class UserTrend extends Widget
{
    protected static ?int $sort = -15;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.user-trend';

    /**
     * Days shown (30, 90, 180 or 365).
     */
    public int $days = 30;

    /**
     * Only admins who may list mentees see these counts.
     */
    public static function canView(): bool
    {
        return UserResource::canViewAny();
    }

    /**
     * Switch the window.
     *
     * @param  int  $days  30, 90, 180 or 365.
     */
    public function setDays(int $days): void
    {
        $this->days = in_array($days, [30, 90, 180, 365], true) ? $days : 30;
    }

    /**
     * Pages, sources and active hours of one WIB day, for the drill-down panel (no re-render).
     *
     * @param  string  $date  WIB date (Y-m-d).
     * @return array{date: string, pages: list<array{page: string, label: string, views: int, avg_seconds: int|null, exit_pct: int}>, sources: list<array{source: string, visits: int}>, hours: list<int>}
     */
    #[Renderless]
    public function dayDetail(string $date): array
    {
        abort_unless(self::canView(), 403);

        return app(CeoDashboardServiceInterface::class)->day($date);
    }

    /**
     * One metric on one WIB day for the pop-up (permintaan Farhan 2026-12-10): count per hour and who they are, each
     * linked to the mentee's track (Super Admin) or account form.
     *
     * @param  string  $metric  signups | active | purchases.
     * @param  string  $date  WIB date (Y-m-d).
     * @return array{metric: string, date: string, total: int, hours: list<int>, users: list<array{id: int, name: string, email: string, at: string, note: string, url: string}>}
     */
    #[Renderless]
    public function metricDay(string $metric, string $date): array
    {
        abort_unless(self::canView(), 403);

        $data = app(CeoDashboardServiceInterface::class)->metricDay($metric, $date, $this->withMoney());
        $track = TrackUser::canTrack();
        $data['users'] = array_map(fn (array $user): array => [...$user, 'url' => UserResource::getUrl($track ? 'track' : 'edit', ['record' => $user['id']])], $data['users']);

        return $data;
    }

    /**
     * Unique active mentees in a dragged range (no re-render).
     *
     * @param  string  $from  First WIB date.
     * @param  string  $to  Last WIB date.
     */
    #[Renderless]
    public function rangeActive(string $from, string $to): int
    {
        abort_unless(self::canView(), 403);

        return app(CeoDashboardServiceInterface::class)->activeUnique($from, $to);
    }

    /**
     * View data: the daily rows of the window.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $this->days = in_array($this->days, [30, 90, 180, 365], true) ? $this->days : 30;
        $with_money = $this->withMoney();
        $from = now('Asia/Jakarta')->subDays($this->days - 1)->toDateString();
        $to = now('Asia/Jakarta')->toDateString();
        $dashboard = app(CeoDashboardServiceInterface::class);

        return [
            'rows' => $dashboard->daily($with_money, $from, $to),
            'active_unique' => $dashboard->activeUnique($from, $to),
            'with_money' => $with_money,
        ];
    }

    /**
     * Purchases only for admins who may read orders while Toko is on.
     */
    private function withMoney(): bool
    {
        return (bool) config('pricing.enabled') && OrderResource::canViewAny();
    }
}

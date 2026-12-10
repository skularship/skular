<?php

namespace App\Filament\Widgets;

use App\Contracts\CeoDashboardServiceInterface;
use App\Enums\AdminRole;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * "Perilaku & retensi" on the CEO dashboard (revisi 2026-12-06, malam): numbers and charts only. Five tiles (visits,
 * average DAU, pages per visit, minutes per visit, share from phones), active hours (per hour, or hour x weekday),
 * pages ranked by most opened / longest read / most left, a page drill-down (where mentees come from and go next,
 * including leaving), traffic sources and weekly retention cohorts. Super Admin only, like the full
 * Perilaku Pengguna page. Data from CeoDashboardServiceInterface. Revisi 2026-12-10: open by default and on the short
 * CEO view too; "Jam aktif" defaults to all time with an optional date range (activeHours()).
 */
class MenteeBehavior extends Widget
{
    protected static ?int $sort = -9;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.mentee-behavior';

    /**
     * Window in days (7, 30 or 90).
     */
    public int $days = 30;

    /**
     * Active hours range (WIB, Y-m-d); both empty = all time, the default (revisi 2026-12-10, Farhan).
     */
    public string $hours_from = '';

    /**
     * End of the active hours range (WIB, Y-m-d).
     */
    public string $hours_to = '';

    /**
     * Only the Super Admin sees mentee behaviour.
     */
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole(AdminRole::SuperAdmin->value);
    }

    /**
     * Switch the window.
     *
     * @param  int  $days  7, 30 or 90.
     */
    public function setDays(int $days): void
    {
        $this->days = in_array($days, [7, 30, 90], true) ? $days : 30;
    }

    /**
     * Active hours over all time again.
     */
    public function allTimeHours(): void
    {
        $this->hours_from = '';
        $this->hours_to = '';
    }

    /**
     * View data.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $dashboard = app(CeoDashboardServiceInterface::class);
        $data = $dashboard->behavior($this->days);
        $active = $dashboard->activeHours($this->hours_from !== '' ? $this->hours_from : null, $this->hours_to !== '' ? $this->hours_to : null);
        // Jam aktif has its own window: all time by default, or the picked dates.
        $data['hours'] = $active['hours'];
        $data['weekdays'] = $active['weekdays'];
        $data['hours_visits'] = $active['visits'];
        $data['hours_from'] = $active['from'];
        $data['hours_to'] = $active['to'];

        return ['data' => $data];
    }
}

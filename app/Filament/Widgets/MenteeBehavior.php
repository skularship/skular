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
 * including leaving), traffic sources and weekly retention cohorts. Starts folded. Super Admin only, like the full
 * Perilaku Pengguna page. Data from CeoDashboardServiceInterface.
 */
class MenteeBehavior extends Widget
{
    protected static ?int $sort = -14;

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
     * View data.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['data' => app(CeoDashboardServiceInterface::class)->behavior($this->days)];
    }
}

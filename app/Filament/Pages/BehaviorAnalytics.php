<?php

namespace App\Filament\Pages;

use App\Contracts\BehaviorAnalyticsServiceInterface;
use App\Enums\AdminRole;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * "Perilaku Pengguna" (revisi 2026-12-05, Super Admin only): first-party behaviour analytics. Funnel from visit to
 * payment and return, traffic sources, top pages and flows with time on page, the purchase page, who started a
 * payment without finishing, who paid, and weekly retention. Data from BehaviorAnalyticsServiceInterface.
 */
class BehaviorAnalytics extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCursorArrowRays;

    protected static ?string $navigationLabel = 'Perilaku Pengguna';

    protected static ?string $title = 'Perilaku Pengguna';

    protected static ?string $slug = 'perilaku-pengguna';

    protected static ?int $navigationSort = -2;

    /** Keputusan Farhan 2026-12-08 malam: /admin is the only dashboard again, so the page is back in the menu. */
    protected static string|UnitEnum|null $navigationGroup = 'Pemantauan Mentee';

    /**
     * @var view-string
     */
    protected string $view = 'filament.pages.behavior-analytics';

    /**
     * Window in days (7, 30 or 90).
     */
    public int $days = 30;

    /**
     * Only the Super Admin sees behaviour data of individual mentees.
     */
    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole(AdminRole::SuperAdmin->value);
    }

    /**
     * Page subheading.
     */
    public function getSubheading(): string|Htmlable|null
    {
        return 'Data pihak pertama Skular (tanpa IP, tanpa pihak ketiga). Angka ringkasan diperbarui tiap 5 menit.';
    }

    /**
     * Keep the window to the offered ranges.
     */
    public function updatedDays(): void
    {
        $this->days = in_array($this->days, [7, 30, 90], true) ? $this->days : 30;
    }

    /**
     * Every section of the page for the chosen window.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $analytics = app(BehaviorAnalyticsServiceInterface::class);

        return [
            'overview' => $analytics->overview($this->days),
            'funnel' => $analytics->funnel($this->days),
            'sources' => $analytics->sources($this->days),
            'pages' => $analytics->topPages($this->days),
            'flows' => $analytics->flows($this->days),
            'purchase' => $analytics->purchase($this->days),
            'unpaid' => $analytics->unpaidCheckouts($this->days),
            'paid' => $analytics->paidOrders($this->days),
            'retention' => $analytics->retention(),
        ];
    }
}

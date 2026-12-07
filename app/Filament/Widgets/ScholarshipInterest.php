<?php

namespace App\Filament\Widgets;

use App\Contracts\CeoDashboardServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * "Peminat beasiswa" on the dashboard (revisi 2026-12-07): per scholarship, detail page views, unique visits, mentees
 * who ticked it and ticks added in the chosen window, sortable. Helps Product pick which scholarships need knowledge
 * first (esai, berkas). Super Admin and Admin Product. Data from CeoDashboardServiceInterface::scholarshipInterest().
 */
class ScholarshipInterest extends Widget
{
    protected static ?int $sort = -12;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * Window in days: 7, 30, 90 or 0 (all).
     */
    public int $days = 30;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.scholarship-interest';

    /**
     * Super Admin and Admin Product.
     */
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([AdminRole::SuperAdmin->value, AdminRole::AdminProduct->value]);
    }

    /**
     * Change the window.
     *
     * @param  int  $days  7, 30, 90 or 0.
     */
    public function setDays(int $days): void
    {
        $this->days = in_array($days, [0, 7, 30, 90], true) ? $days : 30;
    }

    /**
     * View data.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $rows = array_map(fn (array $row): array => [...$row, 'url' => ScholarshipResource::getUrl('edit', ['record' => $row['id']])], app(CeoDashboardServiceInterface::class)->scholarshipInterest($this->days));

        return ['rows' => $rows];
    }
}

<?php

namespace App\Filament\Widgets;

use App\Contracts\CeoDashboardServiceInterface;
use App\Enums\AdminRole;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * "Teknis" on the Operasional & teknis page (revisi 2026-12-06, malam): technical problems taken off the CEO
 * complaint list (e.g. Live Mentor failures). Super Admin only.
 */
class TechHealth extends Widget
{
    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.tech-health';

    /**
     * Only the Super Admin sees technical state.
     */
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole(AdminRole::SuperAdmin->value);
    }

    /**
     * View data.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'issues' => app(CeoDashboardServiceInterface::class)->technicalIssues(),
        ];
    }
}

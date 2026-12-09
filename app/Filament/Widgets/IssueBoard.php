<?php

namespace App\Filament\Widgets;

use App\Contracts\CeoDashboardServiceInterface;
use App\Enums\AdminRole;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * "Keluhan & kebutuhan" on the CEO dashboard (revisi 2026-12-06, malam): what mentees complain about (tickets, wrong
 * scholarship info, Live Mentor feedback, low match ratings) and what they need (Live Mentor topics, unpaid
 * checkouts, Diamond requests, most picked scholarships), highest priority and count first, each opening its detail
 * and admin link. Technical items (AI failures) are on the Teknis page. Carries the reminder of the planned AI
 * auto-fix. Super Admin only. Data from CeoDashboardServiceInterface. Revisi 2026-12-09: shown on Operasional & teknis
 * (/admin/operasional), each detail with the concrete fix from App\Support\IssuePlaybook.
 */
class IssueBoard extends Widget
{
    protected static ?int $sort = -13;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.issue-board';

    /**
     * Only the Super Admin reads the complaint list.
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
        return ['issues' => app(CeoDashboardServiceInterface::class)->issues()];
    }
}

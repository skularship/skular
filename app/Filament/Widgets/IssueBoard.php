<?php

namespace App\Filament\Widgets;

use App\Contracts\CeoDashboardServiceInterface;
use App\Contracts\IssueDrillServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Resources\Users\Pages\TrackUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Renderless;

/**
 * "Keluhan & kebutuhan" on the CEO dashboard (revisi 2026-12-06, malam): what mentees complain about (tickets, wrong
 * scholarship info, Live Mentor feedback, low match ratings) and what they need (Live Mentor topics, unpaid
 * checkouts, Diamond requests, most picked scholarships), highest priority and count first, each opening its detail
 * and admin link. Technical items (AI failures) are on the Teknis page. Carries the reminder of the planned AI
 * auto-fix. Super Admin only. Data from CeoDashboardServiceInterface. Revisi 2026-12-09: shown on Operasional & teknis
 * (/admin/operasional), each detail with the concrete fix from App\Support\IssuePlaybook. Revisi 2026-12-10 (Farhan: "bisa
 * diklik terus sampai ketemu bottleneck-nya"): each row drills into IssueDrillServiceInterface (facts, breakdown,
 * funnel, the reporter's last pages, the rows with a link to each mentee's Jejak page); open on the short CEO view too.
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
     * The drill-down of one item, with a link to the Jejak page of each mentee.
     *
     * @param  string  $id  Item id.
     * @return array<string, mixed>|null
     */
    #[Renderless]
    public function drill(string $id): ?array
    {
        abort_unless(static::canView(), 403);

        $drill = app(IssueDrillServiceInterface::class)->drill(mb_substr($id, 0, 80));

        if ($drill === null) {
            return null;
        }

        $track = TrackUser::canTrack();
        $drill['rows'] = array_map(fn (array $row): array => [...$row, 'url' => $row['user_id'] === null ? null
            : ($track ? UserResource::getUrl('track', ['record' => $row['user_id']]) : UserResource::getUrl('edit', ['record' => $row['user_id']]))], $drill['rows']);

        return $drill;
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

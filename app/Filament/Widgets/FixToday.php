<?php

namespace App\Filament\Widgets;

use App\Contracts\DailyDigestServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Pages\Operational;
use App\Filament\Resources\ScholarshipInfoReports\ScholarshipInfoReportResource;
use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Models\User;
use App\Support\AdminFocus;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * "5 hal yang perlu diperbaiki hari ini" (objektif 3, keputusan Farhan 2026-12-08): the daily digest at the top of
 * the dashboard. The CEO view shows all five; Teknis and Konten show the ones their team acts on.
 */
class FixToday extends Widget
{
    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.fix-today';

    /**
     * Super Admin, Co-Admin, and the content team (Admin Product, Staff Divisi).
     */
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value, AdminRole::AdminProduct->value, AdminRole::StaffDivisi->value]);
    }

    /**
     * View data.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $view = AdminFocus::current($user instanceof User ? $user : null);
        $digest = app(DailyDigestServiceInterface::class)->today();
        $items = $view === 'ceo' ? $digest['items'] : array_values(array_filter($digest['items'], fn (array $item): bool => $item['view'] === $view));

        $links = [
            'tickets' => SupportTicketResource::canViewAny() ? SupportTicketResource::getUrl('index') : null,
            'reports' => ScholarshipInfoReportResource::canViewAny() ? ScholarshipInfoReportResource::getUrl('index') : null,
            'operational' => Operational::canAccess() ? Operational::getUrl() : null,
        ];

        return [
            'items' => array_map(fn (array $item): array => [...$item, 'url' => $links[$item['target'] ?? ''] ?? null], $items),
            'owners' => ['konten' => 'Konten & QC', 'teknis' => 'Teknis'],
        ];
    }
}

<?php

namespace App\Filament\Widgets;

use App\Contracts\StepAnalyticsServiceInterface;
use App\Enums\AdminRole;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * "Langkah terburuk" (P2 2026-12-08, objektif 3 + 6): the Daftar steps to fix first from the nightly step snapshot
 * (steps:snapshot), with completion, stuck mentees and "Bingung" answers. Shown on the CEO and Konten views.
 */
class StepHealth extends Widget
{
    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.step-health';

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
        return ['steps' => app(StepAnalyticsServiceInterface::class)->worstSteps(5)];
    }
}

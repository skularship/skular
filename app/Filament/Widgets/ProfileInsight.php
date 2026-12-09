<?php

namespace App\Filament\Widgets;

use App\Contracts\ProfileInsightServiceInterface;
use App\Enums\AdminRole;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * "Sebaran profil mentee" (keputusan Farhan 2026-12-09): the most common mentee shapes (jenjang + rumpun + kampus) and
 * the spread of every profiling answer, from ProfileInsightServiceInterface::summary(). Aggregates only.
 */
class ProfileInsight extends Widget
{
    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.profile-insight';

    /**
     * Super Admin, Co-Admin, and Admin Product.
     */
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value, AdminRole::AdminProduct->value]);
    }

    /**
     * View data.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return app(ProfileInsightServiceInterface::class)->summary();
    }
}

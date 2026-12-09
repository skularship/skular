<?php

namespace App\Filament\Widgets;

use App\Contracts\MenteeInsightsServiceInterface;
use App\Enums\AdminRole;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * "Profil mentee" on the dashboard (revisi 2026-12-09): who the mentees are, from profiling. The most common answer
 * per question ("mentee paling umum"), the top personas (jenjang → target · tujuan · bidang) with their buyer share,
 * and the full spread per question. Data from MenteeInsightsServiceInterface::profiles().
 */
class MenteeProfileInsight extends Widget
{
    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.mentee-profile-insight';

    /**
     * Super Admin and Admin Product.
     */
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([AdminRole::SuperAdmin->value, AdminRole::AdminProduct->value]);
    }

    /**
     * View data.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['data' => app(MenteeInsightsServiceInterface::class)->profiles()];
    }
}

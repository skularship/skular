<?php

namespace App\Filament\Widgets;

use App\Contracts\MenteeInsightsServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * "Langkah per beasiswa" on the dashboard (revisi 2026-12-09): for each scholarship, how many of the mentees who
 * picked it finished each step of its Daftar path, how many finished everything, and the step where most of them
 * stop. Data from MenteeInsightsServiceInterface::stepCompletion().
 */
class ScholarshipStepProgress extends Widget
{
    protected static ?int $sort = -11;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.scholarship-step-progress';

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
        $data = app(MenteeInsightsServiceInterface::class)->stepCompletion();
        $data['rows'] = array_map(fn (array $row): array => [...$row, 'url' => ScholarshipResource::getUrl('edit', ['record' => $row['id']])], $data['rows']);

        return ['data' => $data];
    }
}

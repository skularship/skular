<?php

namespace App\Filament\Widgets;

use App\Contracts\StepAnalyticsServiceInterface;
use App\Enums\AdminRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * "Penyelesaian langkah per beasiswa" (keputusan Farhan 2026-12-09): for each chosen scholarship, how many mentees
 * chose it, how many finished every step, and done/on-path per Daftar step (row expands). From the nightly
 * steps:snapshot (StepAnalyticsServiceInterface::scholarshipCompletion()); Super Admin/Co-Admin can recount now.
 */
class ScholarshipStepCompletion extends Widget
{
    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.scholarship-step-completion';

    /**
     * Super Admin, Co-Admin, and the content team (Admin Product, Staff Divisi).
     */
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value, AdminRole::AdminProduct->value, AdminRole::StaffDivisi->value]);
    }

    /**
     * Whether the current admin may recount today's snapshot (it walks every mentee's path).
     */
    public function canRecount(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value]);
    }

    /**
     * Recount today's snapshot now instead of waiting for 23:50 WIB. One run at a time.
     */
    public function recount(StepAnalyticsServiceInterface $analytics): void
    {
        abort_unless($this->canRecount(), 403);

        $lock = Cache::lock('steps-snapshot-recount', 300);

        if (! $lock->get()) {
            Notification::make()->title('Sedang dihitung, coba lagi sebentar.')->warning()->send();

            return;
        }

        try {
            @set_time_limit(300);
            $analytics->snapshot(CarbonImmutable::now('Asia/Jakarta'));
            Notification::make()->title('Angka langkah sudah diperbarui.')->success()->send();
        } finally {
            $lock->release();
        }
    }

    /**
     * View data.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [...app(StepAnalyticsServiceInterface::class)->scholarshipCompletion(40), 'can_recount' => $this->canRecount()];
    }
}

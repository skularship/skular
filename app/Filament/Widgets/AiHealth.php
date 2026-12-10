<?php

namespace App\Filament\Widgets;

use App\Contracts\TeamDashboardServiceInterface;
use App\Enums\AdminRole;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * "AI 24 jam terakhir" on the Teknis view (P2 2026-12-08, objektif 6, for Rafi): failed Live Mentor answers, failed Try
 * Out Writing/Speaking assessments, failed and stuck scholarship research runs.
 */
class AiHealth extends StatsOverviewWidget
{
    protected static bool $isLazy = true;

    protected ?string $heading = 'AI 24 jam terakhir';

    /**
     * Super Admin and Co-Admin.
     */
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value]);
    }

    /**
     * One card per AI feature; red when anything failed.
     *
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $ai = app(TeamDashboardServiceInterface::class)->aiFailures(24);
        $mentor_rate = $ai['live_mentor_total'] === 0 ? 0 : (int) round($ai['live_mentor_failed'] / $ai['live_mentor_total'] * 100);

        return [
            Stat::make('Mentor AI gagal', (string) $ai['live_mentor_failed'])
                ->description("{$mentor_rate}% dari {$ai['live_mentor_total']} pertanyaan, Diamond dikembalikan")
                ->color($ai['live_mentor_failed'] > 0 ? 'danger' : 'success'),
            Stat::make('Penilaian Try Out gagal', (string) $ai['tryout_failed'])
                ->description('Writing/Speaking, mentee punya tombol Nilai ulang')
                ->color($ai['tryout_failed'] > 0 ? 'danger' : 'success'),
            Stat::make('Riset beasiswa gagal', (string) $ai['research_failed'])
                ->description($ai['research_processing_stuck'] > 0 ? "{$ai['research_processing_stuck']} macet di proses > 1 jam" : 'Tidak ada yang macet')
                ->color($ai['research_failed'] + $ai['research_processing_stuck'] > 0 ? 'danger' : 'success'),
        ];
    }
}

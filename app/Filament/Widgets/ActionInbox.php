<?php

namespace App\Filament\Widgets;

use App\Contracts\SiteSettingServiceInterface;
use App\Enums\ReportStatus;
use App\Enums\SupportTicketStatus;
use App\Filament\Resources\DiamondRedemptions\DiamondRedemptionResource;
use App\Filament\Resources\ReferralPayouts\ReferralPayoutResource;
use App\Filament\Resources\ScholarshipInfoReports\ScholarshipInfoReportResource;
use App\Filament\Resources\SiteSettingChanges\SiteSettingChangeResource;
use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Models\DiamondRedemption;
use App\Models\ReferralPayout;
use App\Models\ScholarshipInfoReport;
use App\Models\SupportTicket;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * "Perlu ditindak" (revisi 2026-12-05): the queues someone has to clear (money proposals, scholarship info reports,
 * help tickets, Tukar Diamond requests), each linking straight to it. Draft modules left the inbox in revisi
 * 2026-12-06 because the module curriculum is archived. A card only shows when the admin may open that queue.
 */
class ActionInbox extends StatsOverviewWidget
{
    protected static ?int $sort = -5;

    protected ?string $heading = 'Perlu ditindak';

    protected static bool $isLazy = false;

    /**
     * Visible when at least one queue is open to the admin.
     */
    public static function canView(): bool
    {
        return SiteSettingChangeResource::canViewAny()
            || ScholarshipInfoReportResource::canViewAny()
            || SupportTicketResource::canViewAny()
            || DiamondRedemptionResource::canViewAny()
            || ReferralPayoutResource::canViewAny();
    }

    /**
     * One card per queue the admin may open.
     *
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $stats = [];

        if (SiteSettingChangeResource::canViewAny()) {
            $pending = app(SiteSettingServiceInterface::class)->pendingCount();
            $stats[] = $this->card('Persetujuan uang', $pending, 'Usulan harga, Diamond, voucher, batas paket', 'heroicon-m-shield-check', SiteSettingChangeResource::getUrl('index', ['filters' => ['status' => ['value' => 'pending']]]));
        }

        if (ScholarshipInfoReportResource::canViewAny()) {
            $reports = ScholarshipInfoReport::query()->whereIn('status', [ReportStatus::New, ReportStatus::InReview])->count();
            $stats[] = $this->card('Aduan info beasiswa', $reports, 'Mentee menemukan info yang salah', 'heroicon-m-flag', ScholarshipInfoReportResource::getUrl('index'));
        }

        if (SupportTicketResource::canViewAny()) {
            $tickets = SupportTicket::query()->whereIn('status', [SupportTicketStatus::New, SupportTicketStatus::InProgress])->count();
            $stats[] = $this->card('Tiket bantuan', $tickets, 'Pertanyaan mentee belum selesai', 'heroicon-m-lifebuoy', SupportTicketResource::getUrl('index'));
        }

        if (DiamondRedemptionResource::canViewAny()) {
            $redemptions = DiamondRedemption::query()->where('status', DiamondRedemption::STATUS_PENDING)->count();
            $stats[] = $this->card('Tukar Diamond', $redemptions, 'Coaching dan event privat yang perlu dijadwalkan', 'heroicon-m-sparkles', DiamondRedemptionResource::getUrl('index'));
        }

        if (ReferralPayoutResource::canViewAny()) {
            $payouts = ReferralPayout::query()->where('status', ReferralPayout::STATUS_PENDING)->count();
            $stats[] = $this->card('Pencairan referral', $payouts, 'Komisi referral yang perlu ditransfer', 'heroicon-m-banknotes', ReferralPayoutResource::getUrl('index'));
        }

        return $stats;
    }

    /**
     * One queue card: amber with a number to clear, green when empty.
     */
    private function card(string $label, int $count, string $description, string $icon, string $url): Stat
    {
        return Stat::make($label, $count)
            ->description($count > 0 ? $description : 'Beres, tidak ada antrean')
            ->descriptionIcon($icon)
            ->color($count > 0 ? 'warning' : 'success')
            ->url($url);
    }
}

<?php

namespace App\Filament\Resources\ReferralPayouts;

use App\Filament\Resources\ReferralPayouts\Pages\ListReferralPayouts;
use App\Filament\Resources\ReferralPayouts\Tables\ReferralPayoutsTable;
use App\Models\ReferralPayout;
use App\Support\AdminNewFeature;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * "Pencairan referral" (revisi 2026-12-10): payout requests of referral commissions. The team transfers by hand,
 * then marks a row "Sudah ditransfer" or "Tolak" (ReferralServiceInterface::resolvePayout()). Rows are created only
 * by mentees and never deleted. Access: ReferralPayoutPolicy (Shield; Co-Admin review, Super Admin all).
 */
class ReferralPayoutResource extends Resource
{
    protected static ?string $model = ReferralPayout::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Toko & Diamond';

    protected static ?string $navigationLabel = 'Pencairan referral';

    protected static ?string $modelLabel = 'pencairan referral';

    protected static ?string $pluralModelLabel = 'Pencairan referral';

    protected static ?int $navigationSort = 7;

    /**
     * Requests waiting for a transfer on the menu badge, else the red "Baru" marker while fresh.
     */
    public static function getNavigationBadge(): ?string
    {
        $pending = ReferralPayout::query()->where('status', ReferralPayout::STATUS_PENDING)->count();

        return $pending > 0 ? (string) $pending : AdminNewFeature::badge('referral_payouts');
    }

    /**
     * Color of the navigation badge.
     */
    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    /**
     * Build the list table.
     *
     * @param  Table  $table  The table provided by Filament.
     * @return Table The configured table.
     */
    public static function table(Table $table): Table
    {
        return ReferralPayoutsTable::configure($table);
    }

    /**
     * Get the pages (routes) of this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListReferralPayouts::route('/'),
        ];
    }
}

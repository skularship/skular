<?php

namespace App\Filament\Resources\DiamondRedemptions;

use App\Filament\Resources\DiamondRedemptions\Pages\EditDiamondRedemption;
use App\Filament\Resources\DiamondRedemptions\Pages\ListDiamondRedemptions;
use App\Filament\Resources\DiamondRedemptions\Schemas\DiamondRedemptionForm;
use App\Filament\Resources\DiamondRedemptions\Tables\DiamondRedemptionsTable;
use App\Models\DiamondRedemption;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Filament resource for DiamondRedemption ("Tukar Diamond") at /admin/diamond-redemptions (revisi 2026-12-08).
 *
 * Mentees buy extra services with Diamond on /diamond; requests (private event seat, coaching) wait here until the
 * team contacts the mentee and marks them done. Rows are never created or deleted here: the Diamond were already
 * spent (coin_transactions). Access: DiamondRedemptionPolicy (Shield).
 */
class DiamondRedemptionResource extends Resource
{
    protected static ?string $model = DiamondRedemption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Toko & Diamond';

    protected static ?string $navigationLabel = 'Tukar Diamond';

    protected static ?string $modelLabel = 'penukaran Diamond';

    protected static ?string $pluralModelLabel = 'Tukar Diamond';

    protected static ?int $navigationSort = 6;

    /**
     * Pending requests on the menu badge.
     */
    public static function getNavigationBadge(): ?string
    {
        $pending = DiamondRedemption::query()->where('status', DiamondRedemption::STATUS_PENDING)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    /**
     * Build the edit form.
     *
     * @param  Schema  $schema  The schema provided by Filament.
     * @return Schema The configured form schema.
     */
    public static function form(Schema $schema): Schema
    {
        return DiamondRedemptionForm::configure($schema);
    }

    /**
     * Build the list table.
     *
     * @param  Table  $table  The table provided by Filament.
     * @return Table The configured table.
     */
    public static function table(Table $table): Table
    {
        return DiamondRedemptionsTable::configure($table);
    }

    /**
     * Get the pages (routes) of this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListDiamondRedemptions::route('/'),
            'edit' => EditDiamondRedemption::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\ShopStocks;

use App\Filament\Resources\ShopStocks\Pages\CreateShopStock;
use App\Filament\Resources\ShopStocks\Pages\EditShopStock;
use App\Filament\Resources\ShopStocks\Pages\ListShopStocks;
use App\Filament\Resources\ShopStocks\Schemas\ShopStockForm;
use App\Filament\Resources\ShopStocks\Tables\ShopStocksTable;
use App\Models\ShopStock;
use App\Support\AdminNewFeature;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Filament resource "Event berbayar & Coaching" (/admin/shop-stocks, keputusan Farhan 2026-12-09): the team opens or
 * closes the limited Diamond shop items (paid event seats, private coaching), sets the seats left (scarcity shown to
 * mentees as "Sisa N kursi"), a batch label, the event a seat registers for, and a closing time. Prices stay in
 * Pengaturan Situs (money, double approval). Requests to handle are in Tukar Diamond. Access: ShopStockPolicy (Shield).
 */
class ShopStockResource extends Resource
{
    protected static ?string $model = ShopStock::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Toko & Diamond';

    protected static ?string $navigationLabel = 'Event berbayar & Coaching';

    protected static ?string $modelLabel = 'stok layanan';

    protected static ?string $pluralModelLabel = 'Event berbayar & Coaching';

    protected static ?int $navigationSort = 5;

    /**
     * Red "Baru" marker while the menu is new.
     */
    public static function getNavigationBadge(): ?string
    {
        return AdminNewFeature::badge('shop_stocks');
    }

    /**
     * Color of the navigation badge.
     */
    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    /**
     * Build the create/edit form.
     *
     * @param  Schema  $schema  The schema provided by Filament.
     * @return Schema The configured form schema.
     */
    public static function form(Schema $schema): Schema
    {
        return ShopStockForm::configure($schema);
    }

    /**
     * Build the list table.
     *
     * @param  Table  $table  The table provided by Filament.
     * @return Table The configured table.
     */
    public static function table(Table $table): Table
    {
        return ShopStocksTable::configure($table);
    }

    /**
     * Get the pages (routes) of this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListShopStocks::route('/'),
            'create' => CreateShopStock::route('/create'),
            'edit' => EditShopStock::route('/{record}/edit'),
        ];
    }
}

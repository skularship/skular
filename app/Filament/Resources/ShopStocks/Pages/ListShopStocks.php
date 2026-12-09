<?php

namespace App\Filament\Resources\ShopStocks\Pages;

use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\ShopStocks\ShopStockResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of "Event berbayar & Coaching" (ShopStockResource).
 */
class ListShopStocks extends ListRecords
{
    protected static string $resource = ShopStockResource::class;

    /**
     * Header buttons: price shortcut (Pengaturan Situs, money approval) and create.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('prices')
                ->label('Atur harga Diamond')
                ->icon('heroicon-o-currency-dollar')
                ->color('gray')
                ->url(SiteSettings::getUrl()),
            CreateAction::make()->label('Tambah layanan terbatas'),
        ];
    }
}

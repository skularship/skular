<?php

namespace App\Filament\Resources\ShopStocks\Pages;

use App\Filament\Resources\ShopStocks\ShopStockResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of "Event berbayar & Coaching" (ShopStockResource).
 */
class ListShopStocks extends ListRecords
{
    protected static string $resource = ShopStockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah layanan terbatas'),
        ];
    }
}

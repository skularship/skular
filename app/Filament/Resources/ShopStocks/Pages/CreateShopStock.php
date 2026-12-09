<?php

namespace App\Filament\Resources\ShopStocks\Pages;

use App\Filament\Resources\ShopStocks\ShopStockResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

/**
 * Create page of "Event berbayar & Coaching": stock for another request item of the Diamond shop.
 */
class CreateShopStock extends CreateRecord
{
    protected static string $resource = ShopStockResource::class;

    /**
     * Remember who changed it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'updated_by' => Auth::id()];
    }
}

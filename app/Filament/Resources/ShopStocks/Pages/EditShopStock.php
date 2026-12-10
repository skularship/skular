<?php

namespace App\Filament\Resources\ShopStocks\Pages;

use App\Filament\Resources\ShopStocks\ShopStockResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

/**
 * Edit page of "Event berbayar & Coaching". No delete: close the item instead (redemptions keep their item key).
 */
class EditShopStock extends EditRecord
{
    protected static string $resource = ShopStockResource::class;

    /**
     * Remember who changed it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return [...$data, 'updated_by' => Auth::id()];
    }
}

<?php

namespace App\Filament\Resources\DiamondEvents\Pages;

use App\Filament\Resources\DiamondEvents\DiamondEventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of the free Diamond event resource (DiamondEventResource).
 */
class ListDiamondEvents extends ListRecords
{
    protected static string $resource = DiamondEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

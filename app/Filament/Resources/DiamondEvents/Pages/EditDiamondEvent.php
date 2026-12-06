<?php

namespace App\Filament\Resources\DiamondEvents\Pages;

use App\Filament\Resources\DiamondEvents\DiamondEventResource;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page of the free Diamond event resource. No delete: claims stay linked to the event (switch it off instead).
 */
class EditDiamondEvent extends EditRecord
{
    protected static string $resource = DiamondEventResource::class;
}

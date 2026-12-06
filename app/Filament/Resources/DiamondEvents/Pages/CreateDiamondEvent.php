<?php

namespace App\Filament\Resources\DiamondEvents\Pages;

use App\Filament\Resources\DiamondEvents\DiamondEventResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

/**
 * Create page of the free Diamond event resource; records the maker so a different admin approves it.
 */
class CreateDiamondEvent extends CreateRecord
{
    protected static string $resource = DiamondEventResource::class;

    /**
     * Record the maker.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = Auth::id();

        return $data;
    }
}

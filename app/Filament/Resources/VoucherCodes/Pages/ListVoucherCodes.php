<?php

namespace App\Filament\Resources\VoucherCodes\Pages;

use App\Filament\Resources\VoucherCodes\VoucherCodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of the voucher resource (VoucherCodeResource).
 */
class ListVoucherCodes extends ListRecords
{
    protected static string $resource = VoucherCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

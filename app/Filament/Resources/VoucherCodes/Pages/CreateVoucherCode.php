<?php

namespace App\Filament\Resources\VoucherCodes\Pages;

use App\Filament\Resources\VoucherCodes\VoucherCodeResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create page of the voucher resource (VoucherCodeResource).
 */
class CreateVoucherCode extends CreateRecord
{
    protected static string $resource = VoucherCodeResource::class;
}

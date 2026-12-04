<?php

namespace App\Filament\Resources\VoucherCodes\Pages;

use App\Filament\Resources\VoucherCodes\VoucherCodeResource;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page of the voucher resource (VoucherCodeResource). No delete: claimed vouchers keep their history; switch the
 * code off with "Aktif" instead.
 */
class EditVoucherCode extends EditRecord
{
    protected static string $resource = VoucherCodeResource::class;
}

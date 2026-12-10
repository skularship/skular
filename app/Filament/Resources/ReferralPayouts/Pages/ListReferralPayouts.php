<?php

namespace App\Filament\Resources\ReferralPayouts\Pages;

use App\Filament\Resources\ReferralPayouts\ReferralPayoutResource;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of referral payout requests. No create: mentees ask from Paket dan Tagihan.
 */
class ListReferralPayouts extends ListRecords
{
    protected static string $resource = ReferralPayoutResource::class;
}

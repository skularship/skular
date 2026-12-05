<?php

namespace App\Filament\Resources\DiamondRedemptions\Pages;

use App\Filament\Resources\DiamondRedemptions\DiamondRedemptionResource;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of the Diamond redemptions (DiamondRedemptionResource). No create: mentees redeem on /diamond.
 */
class ListDiamondRedemptions extends ListRecords
{
    protected static string $resource = DiamondRedemptionResource::class;
}

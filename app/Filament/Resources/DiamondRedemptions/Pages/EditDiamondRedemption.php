<?php

namespace App\Filament\Resources\DiamondRedemptions\Pages;

use App\Filament\Resources\DiamondRedemptions\DiamondRedemptionResource;
use App\Models\DiamondRedemption;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page of a Diamond redemption: the team sets the status and a note. No delete: the Diamond were spent.
 */
class EditDiamondRedemption extends EditRecord
{
    protected static string $resource = DiamondRedemptionResource::class;

    /**
     * Stamp the handling time when the request leaves "pending".
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['status'] ?? null) !== DiamondRedemption::STATUS_PENDING && $this->getRecord()->getAttribute('handled_at') === null) {
            $data['handled_at'] = now();
        }

        return $data;
    }
}

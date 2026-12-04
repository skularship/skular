<?php

namespace App\Filament\Resources\LandingAnnouncements\Pages;

use App\Filament\Resources\LandingAnnouncements\LandingAnnouncementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page of the landing announcement resource (LandingAnnouncementResource).
 */
class EditLandingAnnouncement extends EditRecord
{
    protected static string $resource = LandingAnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

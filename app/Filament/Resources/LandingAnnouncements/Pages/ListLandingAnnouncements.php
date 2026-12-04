<?php

namespace App\Filament\Resources\LandingAnnouncements\Pages;

use App\Filament\Resources\LandingAnnouncements\LandingAnnouncementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of the landing announcement resource (LandingAnnouncementResource).
 */
class ListLandingAnnouncements extends ListRecords
{
    protected static string $resource = LandingAnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

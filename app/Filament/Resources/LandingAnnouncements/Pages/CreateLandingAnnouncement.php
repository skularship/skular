<?php

namespace App\Filament\Resources\LandingAnnouncements\Pages;

use App\Filament\Resources\LandingAnnouncements\LandingAnnouncementResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create page of the landing announcement resource (LandingAnnouncementResource).
 */
class CreateLandingAnnouncement extends CreateRecord
{
    protected static string $resource = LandingAnnouncementResource::class;
}

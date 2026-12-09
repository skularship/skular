<?php

namespace App\Filament\Resources\StepVideos\Pages;

use App\Filament\Resources\StepVideos\StepVideoResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create page of "Video langkah & Kelas" (StepVideoResource).
 */
class CreateStepVideo extends CreateRecord
{
    protected static string $resource = StepVideoResource::class;
}

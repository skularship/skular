<?php

namespace App\Filament\Resources\StepVideos\Pages;

use App\Filament\Resources\StepVideos\StepVideoResource;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page of "Video langkah & Kelas" (StepVideoResource). Videos are switched off, not deleted.
 */
class EditStepVideo extends EditRecord
{
    protected static string $resource = StepVideoResource::class;
}

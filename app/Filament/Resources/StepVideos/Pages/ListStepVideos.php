<?php

namespace App\Filament\Resources\StepVideos\Pages;

use App\Filament\Resources\StepVideos\StepVideoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of "Video langkah & Kelas" (StepVideoResource).
 */
class ListStepVideos extends ListRecords
{
    protected static string $resource = StepVideoResource::class;

    /**
     * Header buttons.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah video')];
    }
}

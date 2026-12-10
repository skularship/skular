<?php

namespace App\Filament\Resources\Scholarships\Pages;

use App\Filament\Resources\Scholarships\ScholarshipResource;
use App\Filament\Widgets\ScholarshipDataHealth;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of the Beasiswa resource (ScholarshipResource).
 */
class ListScholarships extends ListRecords
{
    protected static string $resource = ScholarshipResource::class;

    /**
     * Kesehatan data beasiswa (2026-12-08) above the list.
     *
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [ScholarshipDataHealth::class];
    }

    /**
     * Header actions: create.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Resources\DocumentExamples\Pages;

use App\Filament\Resources\DocumentExamples\DocumentExampleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of the document example resource (DocumentExampleResource).
 */
class ListDocumentExamples extends ListRecords
{
    protected static string $resource = DocumentExampleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

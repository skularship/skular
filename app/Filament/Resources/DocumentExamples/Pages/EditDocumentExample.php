<?php

namespace App\Filament\Resources\DocumentExamples\Pages;

use App\Filament\Resources\DocumentExamples\DocumentExampleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page of the document example resource (DocumentExampleResource).
 */
class EditDocumentExample extends EditRecord
{
    protected static string $resource = DocumentExampleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Resources\DocumentExamples\Pages;

use App\Filament\Resources\DocumentExamples\DocumentExampleResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create page of the document example resource (DocumentExampleResource).
 */
class CreateDocumentExample extends CreateRecord
{
    protected static string $resource = DocumentExampleResource::class;
}

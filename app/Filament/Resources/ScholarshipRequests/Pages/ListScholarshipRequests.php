<?php

namespace App\Filament\Resources\ScholarshipRequests\Pages;

use App\Filament\Resources\ScholarshipRequests\ScholarshipRequestResource;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of the Permintaan beasiswa resource (ScholarshipRequestResource).
 */
class ListScholarshipRequests extends ListRecords
{
    protected static string $resource = ScholarshipRequestResource::class;
}

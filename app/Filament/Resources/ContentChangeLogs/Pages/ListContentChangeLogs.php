<?php

namespace App\Filament\Resources\ContentChangeLogs\Pages;

use App\Filament\Resources\ContentChangeLogs\ContentChangeLogResource;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of the Riwayat konten resource (ContentChangeLogResource).
 */
class ListContentChangeLogs extends ListRecords
{
    protected static string $resource = ContentChangeLogResource::class;
}

<?php

namespace App\Filament\Resources\ContentChangeLogs\Pages;

use App\Filament\Resources\ContentChangeLogs\ContentChangeLogResource;
use App\Filament\Resources\ContentChangeLogs\Tables\ContentChangeLogsTable;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

/**
 * Detail page of the Riwayat konten resource, with the "Kembalikan versi ini" action.
 */
class ViewContentChangeLog extends ViewRecord
{
    protected static string $resource = ContentChangeLogResource::class;

    /**
     * Header actions of the page.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [ContentChangeLogsTable::revertAction()];
    }
}

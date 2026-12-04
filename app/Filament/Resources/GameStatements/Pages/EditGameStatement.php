<?php

namespace App\Filament\Resources\GameStatements\Pages;

use App\Filament\Resources\GameStatements\GameStatementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page of the game statement resource (GameStatementResource).
 */
class EditGameStatement extends EditRecord
{
    protected static string $resource = GameStatementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

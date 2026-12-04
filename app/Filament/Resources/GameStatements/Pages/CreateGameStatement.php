<?php

namespace App\Filament\Resources\GameStatements\Pages;

use App\Filament\Resources\GameStatements\GameStatementResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create page of the game statement resource (GameStatementResource).
 */
class CreateGameStatement extends CreateRecord
{
    protected static string $resource = GameStatementResource::class;
}

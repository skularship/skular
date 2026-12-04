<?php

namespace App\Filament\Resources\GameStatements;

use App\Filament\Resources\GameStatements\Pages\CreateGameStatement;
use App\Filament\Resources\GameStatements\Pages\EditGameStatement;
use App\Filament\Resources\GameStatements\Pages\ListGameStatements;
use App\Filament\Resources\GameStatements\Schemas\GameStatementForm;
use App\Filament\Resources\GameStatements\Tables\GameStatementsTable;
use App\Models\GameStatement;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Filament resource for GameStatement ("Soal Game") at /admin/game-statements.
 *
 * SOP: the team writes short, general statements about scholarship prep for the "Benar atau Mitos?" game, each with
 * a one-line reason. The game uses these once config('game.min_statements') are active; "Salin soal bawaan" copies
 * the built-in list as a starting point. Access is governed by GameStatementPolicy (Shield).
 */
class GameStatementResource extends Resource
{
    protected static ?string $model = GameStatement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static string|UnitEnum|null $navigationGroup = 'Materi & Latihan';

    protected static ?string $navigationLabel = 'Soal Game';

    protected static ?string $modelLabel = 'soal game';

    protected static ?string $pluralModelLabel = 'Soal Game';

    protected static ?int $navigationSort = 50;

    protected static ?string $recordTitleAttribute = 'text';

    /**
     * Build the create/edit form.
     *
     * @param  Schema  $schema  The schema provided by Filament.
     * @return Schema The configured form schema.
     */
    public static function form(Schema $schema): Schema
    {
        return GameStatementForm::configure($schema);
    }

    /**
     * Build the list table.
     *
     * @param  Table  $table  The table provided by Filament.
     * @return Table The configured table.
     */
    public static function table(Table $table): Table
    {
        return GameStatementsTable::configure($table);
    }

    /**
     * Get the pages (routes) of this resource.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListGameStatements::route('/'),
            'create' => CreateGameStatement::route('/create'),
            'edit' => EditGameStatement::route('/{record}/edit'),
        ];
    }
}

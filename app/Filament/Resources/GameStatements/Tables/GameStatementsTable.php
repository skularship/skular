<?php

namespace App\Filament\Resources\GameStatements\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/**
 * List table of game statements.
 */
class GameStatementsTable
{
    /**
     * Add columns, filters and actions to the table.
     *
     * @param  Table  $table  The table to configure.
     * @return Table The configured table.
     */
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('text')->label('Pernyataan')->searchable()->wrap(),
                IconColumn::make('is_true')->label('Benar?')->boolean(),
                TextColumn::make('explanation')->label('Alasan')->limit(60)->toggleable(),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->filters([
                TernaryFilter::make('is_true')->label('Jawaban')->trueLabel('Benar')->falseLabel('Mitos'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->emptyStateHeading('Belum ada soal game')
            ->emptyStateDescription('Selama soal aktif kurang dari batas minimal, game memakai soal bawaan. Klik "Salin soal bawaan" untuk mulai dari situ.')
            ->emptyStateIcon('heroicon-o-puzzle-piece');
    }
}

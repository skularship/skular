<?php

namespace App\Filament\Resources\DocumentExamples\Tables;

use App\Models\DocumentExample;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/**
 * List table of document examples with their picture and aliases.
 */
class DocumentExamplesTable
{
    /**
     * Add columns and actions to the table.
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
                ImageColumn::make('image_path')->label('Gambar')->state(fn (DocumentExample $record): ?string => $record->imageUrl())->height(56),
                TextColumn::make('title')->label('Berkas')->searchable(),
                TextColumn::make('aliases')->label('Kata dicocokkan')->badge()->limitList(4),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->emptyStateHeading('Belum ada contoh berkas');
    }
}

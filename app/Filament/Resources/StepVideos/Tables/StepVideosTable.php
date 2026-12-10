<?php

namespace App\Filament\Resources\StepVideos\Tables;

use App\Models\StepVideo;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Table of "Video langkah & Kelas": step, class, title, order, Pro, shown.
 */
class StepVideosTable
{
    /**
     * Configure the table.
     *
     * @param  Table  $table  The table to configure.
     * @return Table The configured table.
     */
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->columns([
                TextColumn::make('step_key')->label('Langkah')
                    ->formatStateUsing(fn (StepVideo $record): string => (string) config('journey.path.'.$record->step_key.'.title', $record->step_key))
                    ->badge(),
                TextColumn::make('series')->label('Kelas')->placeholder('-'),
                TextColumn::make('title')->label('Judul')->weight('bold')->searchable(),
                TextColumn::make('position')->label('Urutan')->sortable(),
                IconColumn::make('is_pro')->label('Pro')->boolean(),
                ToggleColumn::make('is_active')->label('Tampil'),
            ])
            ->filters([
                SelectFilter::make('step_key')->label('Langkah')
                    ->options(fn (): array => StepVideo::query()->distinct()->pluck('step_key', 'step_key')->all()),
            ])
            ->recordActions([EditAction::make()]);
    }
}

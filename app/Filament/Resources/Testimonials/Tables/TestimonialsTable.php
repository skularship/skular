<?php

namespace App\Filament\Resources\Testimonials\Tables;

use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/**
 * List table of testimonials, in the order they appear on the Toko page.
 */
class TestimonialsTable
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
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('quote')->label('Kutipan')->limit(80)->wrap(),
                TextColumn::make('source')->label('Sumber'),
                IconColumn::make('has_permission')->label('Izin')->boolean(),
                ToggleColumn::make('is_active')->label('Tampil'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->emptyStateHeading('Belum ada testimoni')
            ->emptyStateDescription('Selama kosong, halaman Toko tidak menampilkan bagian testimoni sama sekali.')
            ->emptyStateIcon('heroicon-o-chat-bubble-bottom-center-text')
            ->emptyStateActions([
                CreateAction::make()->label('Tambah testimoni'),
            ]);
    }
}

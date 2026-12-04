<?php

namespace App\Filament\Resources\Notices\Tables;

use App\Enums\NoticeCategory;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * List table of mentee notifications.
 */
class NoticesTable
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
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('category')->label('Jenis')->badge(),
                TextColumn::make('title')->label('Judul')->searchable()->wrap(),
                ToggleColumn::make('is_active')->label('Aktif'),
                TextColumn::make('starts_at')->label('Mulai')->dateTime()->sortable(),
                TextColumn::make('ends_at')->label('Selesai')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')->label('Jenis')->options(NoticeCategory::options()),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->emptyStateHeading('Belum ada notifikasi')
            ->emptyStateDescription('Kabari mentee soal event, promo, atau fitur baru lewat lonceng di kanan atas.')
            ->emptyStateIcon('heroicon-o-bell')
            ->emptyStateActions([
                CreateAction::make()->label('Tambah notifikasi'),
            ]);
    }
}

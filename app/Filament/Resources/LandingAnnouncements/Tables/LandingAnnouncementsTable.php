<?php

namespace App\Filament\Resources\LandingAnnouncements\Tables;

use App\Models\LandingAnnouncement;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/**
 * List table of the landing announcement resource (columns, filters and actions).
 */
class LandingAnnouncementsTable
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
            ->columns([
                TextColumn::make('message')
                    ->label('Pesan')
                    ->description(fn (LandingAnnouncement $record): ?string => $record->link_url)
                    ->searchable()
                    ->weight('semibold')
                    ->wrap(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->label('Mulai')
                    ->dateTime('d M Y H:i', 'Asia/Jakarta')
                    ->placeholder('Langsung')
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('Berhenti')
                    ->dateTime('d M Y H:i', 'Asia/Jakarta')
                    ->placeholder('Tanpa batas')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->label('Hapus'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada pengumuman')
            ->emptyStateDescription('Tambahkan pesan pertama. Selama kosong, bar pengumuman tidak tampil di landing page.')
            ->emptyStateIcon('heroicon-o-megaphone');
    }
}

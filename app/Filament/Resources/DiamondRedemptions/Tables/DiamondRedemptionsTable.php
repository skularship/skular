<?php

namespace App\Filament\Resources\DiamondRedemptions\Tables;

use App\Models\DiamondRedemption;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * List of Diamond redemptions, pending first.
 */
class DiamondRedemptionsTable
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
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime()->sortable(),
                TextColumn::make('user.name')->label('Mentee')->description(fn (DiamondRedemption $record): string => (string) $record->user->email)->searchable(),
                TextColumn::make('item')->label('Layanan')->formatStateUsing(fn (DiamondRedemption $record): string => $record->itemTitle()),
                TextColumn::make('cost')->label('Diamond')->numeric(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        DiamondRedemption::STATUS_DONE => 'Selesai',
                        DiamondRedemption::STATUS_CANCELLED => 'Dibatalkan',
                        default => 'Menunggu',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        DiamondRedemption::STATUS_DONE => 'success',
                        DiamondRedemption::STATUS_CANCELLED => 'gray',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    DiamondRedemption::STATUS_PENDING => 'Menunggu',
                    DiamondRedemption::STATUS_DONE => 'Selesai',
                    DiamondRedemption::STATUS_CANCELLED => 'Dibatalkan',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->emptyStateHeading('Belum ada penukaran')
            ->emptyStateDescription('Mentee menukar Diamond di halaman Diamond. Permintaan coaching dan event privat muncul di sini.')
            ->emptyStateIcon('heroicon-o-sparkles');
    }
}

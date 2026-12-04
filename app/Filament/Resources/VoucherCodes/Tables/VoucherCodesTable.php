<?php

namespace App\Filament\Resources\VoucherCodes\Tables;

use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/**
 * List table of voucher codes with their claims.
 */
class VoucherCodesTable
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
                TextColumn::make('code')->label('Kode')->searchable()->copyable(),
                TextColumn::make('percent')->label('Diskon')->suffix('%'),
                TextColumn::make('claimed_count')->label('Diklaim')->formatStateUsing(fn ($state, $record): string => $state.($record->max_claims ? ' / '.$record->max_claims : '')),
                TextColumn::make('ends_at')->label('Berakhir')->dateTime()->placeholder('Tanpa batas'),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->emptyStateHeading('Belum ada voucher')
            ->emptyStateDescription('Buat kode yang bisa diklaim mentee di Toko. Voucher gacha dibuat otomatis, tidak lewat sini.')
            ->emptyStateIcon('heroicon-o-ticket')
            ->emptyStateActions([
                CreateAction::make()->label('Buat voucher'),
            ]);
    }
}

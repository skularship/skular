<?php

namespace App\Filament\Resources\ShopStocks\Tables;

use App\Models\DiamondRedemption;
use App\Models\ShopStock;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * List of "Event berbayar & Coaching": open switch, seats left (editable in place), batch, event, and how many
 * requests still wait in Tukar Diamond.
 */
class ShopStocksTable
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
            ->columns([
                TextColumn::make('item')->label('Layanan')->formatStateUsing(fn (ShopStock $record): string => $record->itemTitle())->weight('bold'),
                TextColumn::make('price')->label('Harga (Diamond Pro)')
                    ->state(fn (ShopStock $record): int => (int) config('coins.shop.'.$record->item.'.cost', 0))->numeric(),
                ToggleColumn::make('is_open')->label('Buka')
                    ->afterStateUpdated(fn (ShopStock $record) => $record->forceFill(['updated_by' => Auth::id()])->save()),
                TextColumn::make('stock')->label('Sisa kursi')->placeholder('Tanpa batas')->numeric()
                    ->color(fn (ShopStock $record): string => $record->stock !== null && $record->stock <= 3 ? 'danger' : 'gray'),
                TextColumn::make('label')->label('Batch')->placeholder('-')->wrap(),
                TextColumn::make('event.title')->label('Event')->placeholder('-')->wrap(),
                TextColumn::make('pending')->label('Menunggu dihubungi')
                    ->state(fn (ShopStock $record): int => DiamondRedemption::query()->where('item', $record->item)->where('status', DiamondRedemption::STATUS_PENDING)->count())
                    ->badge()->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray'),
                TextColumn::make('closes_at')->label('Tutup')->dateTime('d M Y H:i', 'Asia/Jakarta')->placeholder('-'),
            ])
            ->recordActions([
                EditAction::make()->label('Atur'),
            ])
            ->emptyStateHeading('Belum ada layanan terbatas');
    }
}

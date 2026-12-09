<?php

namespace App\Filament\Resources\ShopStocks\Schemas;

use App\Models\Event;
use App\Models\ShopStock;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Form of "Event berbayar & Coaching" (keputusan Farhan 2026-12-09): open/close, seats left, batch label, event and
 * closing time of one limited Diamond shop item. The price is read only here; it changes in Pengaturan Situs.
 */
class ShopStockForm
{
    /**
     * Add the form components to the schema.
     *
     * @param  Schema  $schema  The schema to configure.
     * @return Schema The configured schema.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Layanan')
                    ->schema([
                        Select::make('item')
                            ->label('Layanan')
                            ->options(fn (): array => self::itemOptions())
                            ->required()
                            ->live()
                            ->unique(ShopStock::class, 'item', ignoreRecord: true)
                            ->disabledOn('edit'),
                        Text::make(fn (Get $get): string => 'Harga: '.number_format((int) config('coins.shop.'.$get('item').'.cost', 0), 0, ',', '.').' Diamond (harga Pro; non-Pro '.(int) config('coins.non_pro_multiplier', 2).'x). Ubah harga, nama, dan keterangan di Pengaturan Situs > Toko.')
                            ->visible(fn (Get $get): bool => filled($get('item'))),
                        Toggle::make('is_open')
                            ->label('Buka sekarang')
                            ->helperText('Mati = mentee melihat "Segera hadir" dan tidak bisa menukar.'),
                        TextInput::make('stock')
                            ->label('Sisa kursi')
                            ->helperText('Tampil ke mentee sebagai "Sisa N kursi" dan berkurang otomatis tiap penukaran. Kosongkan untuk tanpa batas.')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(10000),
                        TextInput::make('label')
                            ->label('Label batch')
                            ->placeholder('Mis. Kelas Esai BU, Sabtu 20 Des')
                            ->maxLength(120),
                        Select::make('event_id')
                            ->label('Event (opsional)')
                            ->helperText('Mentee yang menukar langsung terdaftar di event ini.')
                            ->options(fn (): array => Event::query()->latest('starts_at')->limit(50)->pluck('title', 'id')->all())
                            ->searchable(),
                        DateTimePicker::make('closes_at')
                            ->label('Tutup penukaran (WIB, opsional)')
                            ->timezone(Event::DISPLAY_TIMEZONE)
                            ->seconds(false),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * Request items of the Diamond shop (config('coins.shop'), type request).
     *
     * @return array<string, string>
     */
    private static function itemOptions(): array
    {
        return collect((array) config('coins.shop', []))
            ->filter(fn ($item): bool => is_array($item) && ($item['type'] ?? 'request') === 'request')
            ->map(fn (array $item, string $key): string => (string) ($item['title'] ?? $key))
            ->all();
    }
}

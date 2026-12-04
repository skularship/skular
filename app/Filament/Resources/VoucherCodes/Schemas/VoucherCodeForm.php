<?php

namespace App\Filament\Resources\VoucherCodes\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Create/edit form of a voucher code: the code, the discount (5-15%), when it can be claimed, how many claims, and
 * how long a claimed voucher lasts.
 */
class VoucherCodeForm
{
    /**
     * Add the form components to the schema.
     *
     * @param  Schema  $schema  The schema to configure.
     * @return Schema The configured schema.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Voucher')
                ->description('Mentee mengetik kode ini di Toko untuk klaim (sekali per akun). Cek margin paket sebelum menaikkan persen diskon.')
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Kode')
                        ->required()
                        ->maxLength(40)
                        ->unique(ignoreRecord: true)
                        ->regex('/^[A-Za-z0-9\-]+$/')
                        ->dehydrateStateUsing(fn (?string $state): string => Str::upper(trim((string) $state)))
                        ->helperText('Huruf, angka, dan tanda minus. Disimpan huruf besar.'),
                    TextInput::make('percent')
                        ->label('Diskon (%)')
                        ->numeric()
                        ->required()
                        ->minValue((int) config('voucher.min_percent', 5))
                        ->maxValue((int) config('voucher.max_percent', 15)),
                    TextInput::make('label')->label('Catatan tim')->maxLength(120)->columnSpanFull(),
                    DateTimePicker::make('starts_at')->label('Mulai bisa diklaim'),
                    DateTimePicker::make('ends_at')->label('Berakhir'),
                    TextInput::make('max_claims')->label('Maksimal klaim')->numeric()->minValue(1)->helperText('Kosong = tanpa batas.'),
                    TextInput::make('valid_hours')->label('Berlaku (jam) setelah diklaim')->numeric()->minValue(1)->helperText('Kosong = sampai tanggal berakhir.'),
                    Toggle::make('is_active')->label('Aktif')->default(true),
                ]),
        ]);
    }
}

<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Edit form schema of the Paket Pro resource.
 */
class ProductForm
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
                Section::make('Paket')
                    ->description('Harga, jumlah Diamond, dan status jual diubah di Pengaturan Situs dengan persetujuan ganda. Di sini hanya nama dan lama aktif.')
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode paket')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Dipakai kode aplikasi, tidak bisa diubah.'),
                        TextInput::make('name')
                            ->label('Nama paket')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('price_normal')
                            ->label('Harga normal (Rp)')
                            ->required()
                            ->integer()
                            ->minValue(1000)
                            ->maxValue(10000000)
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Ubah lewat Pengaturan Situs > Toko & Diamond (berlaku setelah persetujuan ganda).'),
                        TextInput::make('price_launching')
                            ->label('Harga launching (Rp)')
                            ->integer()
                            ->minValue(1000)
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Kosong sejak 2026-12-05 (diskon launching dihapus, diganti diskon bertumpuk kode voucher + Lucky Draw). '.'Ubah lewat Pengaturan Situs > Toko & Diamond (berlaku setelah persetujuan ganda).'),
                        TextInput::make('duration_days')
                            ->label('Lama aktif (hari)')
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(1100)
                            ->helperText('Paket Diamond: isi 0.'),
                        TextInput::make('coin_amount')
                            ->label('Jumlah Diamond (paket Diamond Skular)')
                            ->integer()
                            ->minValue(1)
                            ->nullable()
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Kosong = paket Pro. '.'Ubah lewat Pengaturan Situs > Toko & Diamond (berlaku setelah persetujuan ganda).'),
                        Toggle::make('is_active')
                            ->label('Dijual')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Ubah lewat Pengaturan Situs > Toko & Diamond (berlaku setelah persetujuan ganda).'),
                    ])
                    ->columns(2),
            ]);
    }
}

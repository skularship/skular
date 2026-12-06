<?php

namespace App\Filament\Resources\DiamondEvents\Schemas;

use App\Contracts\DiamondEventServiceInterface;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Create/edit form of a free Diamond event: title and text, reward, places, window and optional total cap.
 */
class DiamondEventForm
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
            Section::make('Event')
                ->description('Mentee klaim sekali per akun. Mengubah hadiah, kuota, tempat, atau waktu membuat event perlu disetujui lagi. Cek biayanya dulu: tiap Diamond gratis mengurangi pendapatan.')
                ->schema([
                    TextInput::make('title')
                        ->label('Judul')
                        ->required()
                        ->maxLength(120)
                        ->placeholder('Contoh: Bonus Hari Pendidikan')
                        ->columnSpanFull(),
                    Textarea::make('body')
                        ->label('Teks singkat (opsional)')
                        ->rows(2)
                        ->maxLength(400)
                        ->columnSpanFull(),
                    TextInput::make('reward')
                        ->label('Diamond per mentee')
                        ->numeric()
                        ->integer()
                        ->required()
                        ->minValue(1)
                        ->maxValue(500),
                    TextInput::make('max_claims')
                        ->label('Kuota total klaim (kosong = tanpa batas)')
                        ->numeric()
                        ->integer()
                        ->minValue(1),
                    Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true),
                ])
                ->columns(2),
            Section::make('Tempat tampil')
                ->schema([
                    CheckboxList::make('places')
                        ->label('Muncul di')
                        ->options(DiamondEventServiceInterface::PLACES)
                        ->required()
                        ->columns(2),
                ]),
            Section::make('Waktu')
                ->schema([
                    DateTimePicker::make('starts_at')->label('Mulai (kosong = setelah disetujui)'),
                    DateTimePicker::make('ends_at')->label('Selesai (kosong = terus)')->after('starts_at'),
                ])
                ->columns(2),
        ]);
    }
}

<?php

namespace App\Filament\Resources\GameStatements\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Create/edit form of a game statement: the statement, Benar or Mitos, the short reason, order and visibility.
 */
class GameStatementForm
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
            Section::make('Soal')
                ->description('Satu kalimat umum yang benar untuk kebanyakan beasiswa. Hindari angka atau syarat yang khusus satu beasiswa.')
                ->schema([
                    Textarea::make('text')
                        ->label('Pernyataan')
                        ->required()
                        ->rows(2)
                        ->maxLength(240)
                        ->placeholder('Contoh: IPK tinggi pasti bikin kamu lolos beasiswa.')
                        ->columnSpanFull(),
                    ToggleButtons::make('is_true')
                        ->label('Jawaban')
                        ->options([1 => 'Benar', 0 => 'Mitos'])
                        ->colors([1 => 'success', 0 => 'danger'])
                        ->inline()
                        ->default(1)
                        ->required(),
                    TextInput::make('sort_order')
                        ->label('Urutan')
                        ->numeric()
                        ->minValue(0)
                        ->default(0),
                    Textarea::make('explanation')
                        ->label('Alasan singkat')
                        ->required()
                        ->rows(2)
                        ->maxLength(400)
                        ->helperText('Tampil tepat setelah mentee menjawab. Pakai "kamu".')
                        ->columnSpanFull(),
                    Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true),
                ])
                ->columns(2),
        ]);
    }
}

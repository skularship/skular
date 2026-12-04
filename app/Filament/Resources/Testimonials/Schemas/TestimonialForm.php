<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Create/edit form of a testimonial: who said it, the quote in their own words, where it came from, the owner's
 * permission, and whether it shows on the Toko page.
 */
class TestimonialForm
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
            Section::make('Testimoni')
                ->description('Hanya kutipan asli dari pengguna Skular, ditulis apa adanya. Jangan mengarang atau menulis ulang isinya, dan jangan menjanjikan kelolosan.')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama atau username')
                        ->required()
                        ->maxLength(80)
                        ->placeholder('Contoh: Nadia, atau @nadia.s2'),
                    TextInput::make('context')
                        ->label('Keterangan')
                        ->maxLength(120)
                        ->placeholder('Contoh: Mentee S2, 2026'),
                    Textarea::make('quote')
                        ->label('Kutipan')
                        ->required()
                        ->rows(4)
                        ->maxLength(600)
                        ->columnSpanFull(),
                    TextInput::make('source')
                        ->label('Sumber')
                        ->maxLength(80)
                        ->placeholder('Contoh: Instagram, Form masukan'),
                    TextInput::make('sort_order')
                        ->label('Urutan')
                        ->numeric()
                        ->minValue(0)
                        ->default(0),
                    Toggle::make('has_permission')
                        ->label('Pemiliknya sudah mengizinkan kutipan ini ditampilkan')
                        ->helperText('Tanpa izin, testimoni tidak akan tampil di halaman Toko.')
                        ->accepted()
                        ->columnSpanFull(),
                    Toggle::make('is_active')
                        ->label('Tampil di halaman Toko')
                        ->default(true),
                ])
                ->columns(2),
        ]);
    }
}

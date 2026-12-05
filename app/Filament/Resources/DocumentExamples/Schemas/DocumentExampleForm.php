<?php

namespace App\Filament\Resources\DocumentExamples\Schemas;

use App\Models\DocumentExample;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Create/edit form of a document example: key, name, aliases matched against checklist names, the picture (a fictional
 * replica marked CONTOH), its alt text and a short tip.
 */
class DocumentExampleForm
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
            Section::make('Contoh berkas')
                ->description('Satu gambar per jenis berkas, dipakai di semua beasiswa. Hanya replika fiktif atau dokumen bertanda CONTOH; jangan pernah mengunggah dokumen asli milik orang.')
                ->schema([
                    TextInput::make('key')
                        ->label('Kode')
                        ->required()
                        ->maxLength(40)
                        ->alphaDash()
                        ->unique(ignoreRecord: true)
                        ->helperText('Huruf kecil dan tanda hubung, mis. kartu-keluarga.'),
                    TextInput::make('title')->label('Nama berkas')->required()->maxLength(120),
                    TagsInput::make('aliases')
                        ->label('Kata yang dicocokkan')
                        ->helperText('Nama lain di checklist, mis. "kk", "kartu keluarga". Cocok per kata utuh; yang paling panjang menang.')
                        ->columnSpanFull(),
                    FileUpload::make('image_path')
                        ->label('Gambar contoh')
                        ->image()
                        ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])
                        ->maxSize(2048)
                        ->disk('public')
                        ->directory('contoh-berkas')
                        ->visibility('public')
                        ->helperText('Kosongkan bila memakai gambar bawaan ('.DocumentExample::ASSET_DIRECTORY.').')
                        ->columnSpanFull(),
                    TextInput::make('alt_text')->label('Deskripsi gambar')->maxLength(200)->columnSpanFull(),
                    Textarea::make('note')->label('Tips singkat untuk mentee')->rows(2)->maxLength(300)->columnSpanFull(),
                    TextInput::make('sort_order')->label('Urutan')->numeric()->minValue(0)->default(0),
                    Toggle::make('is_active')->label('Aktif')->default(true),
                ])
                ->columns(2),
        ]);
    }
}

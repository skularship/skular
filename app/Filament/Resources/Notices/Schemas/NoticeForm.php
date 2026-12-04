<?php

namespace App\Filament\Resources\Notices\Schemas;

use App\Enums\NoticeCategory;
use App\Services\NoticeService;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Create/edit form of a mentee notification: category, short title and text, optional link with its button label,
 * and the time window.
 */
class NoticeForm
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
            Section::make('Isi notifikasi')
                ->description('Tampil di lonceng kanan atas aplikasi mentee. Pakai bahasa santai dan "kamu".')
                ->schema([
                    Select::make('category')
                        ->label('Jenis')
                        ->options(NoticeCategory::class)
                        ->default(NoticeCategory::Info->value)
                        ->required(),
                    Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true),
                    TextInput::make('title')
                        ->label('Judul')
                        ->required()
                        ->maxLength(120)
                        ->placeholder('Contoh: Coba fitur suara di Ceritain Pengalaman')
                        ->columnSpanFull(),
                    Textarea::make('body')
                        ->label('Teks singkat')
                        ->rows(2)
                        ->maxLength(400)
                        ->columnSpanFull(),
                    TextInput::make('url')
                        ->label('Tautan (opsional)')
                        ->maxLength(500)
                        ->placeholder('/kenali-diri atau https://...')
                        ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            if (filled($value) && NoticeService::safeUrl((string) $value) === null) {
                                $fail('Pakai alamat di dalam Skular (diawali /) atau tautan https.');
                            }
                        }),
                    TextInput::make('cta_label')
                        ->label('Teks tombol')
                        ->maxLength(40)
                        ->placeholder('Coba sekarang'),
                ])
                ->columns(2),
            Section::make('Waktu tampil')
                ->schema([
                    DateTimePicker::make('starts_at')->label('Mulai (kosong = sekarang)'),
                    DateTimePicker::make('ends_at')->label('Selesai (kosong = terus)')->after('starts_at'),
                ])
                ->columns(2),
        ]);
    }
}

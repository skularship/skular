<?php

namespace App\Filament\Resources\StepVideos\Schemas;

use App\Support\VideoEmbed;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Form of one learning video of a Daftar step: step, class name, title, YouTube/Drive link, order, Pro only.
 */
class StepVideoForm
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
                Section::make('Video')
                    ->schema([
                        Select::make('step_key')
                            ->label('Tampil di langkah')
                            ->options(fn (): array => self::stepOptions())
                            ->default('esai')
                            ->required(),
                        TextInput::make('series')
                            ->label('Nama kelas (opsional)')
                            ->placeholder('Mis. Kelas esai')
                            ->helperText('Video dengan nama kelas yang sama di satu langkah tampil berurutan sebagai satu kelas.')
                            ->maxLength(120),
                        TextInput::make('title')
                            ->label('Judul')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),
                        TextInput::make('video_url')
                            ->label('Link YouTube/Drive')
                            ->required()
                            ->url()
                            ->maxLength(255)
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (VideoEmbed::url((string) $value) === null) {
                                    $fail('Pakai link YouTube (watch/live/youtu.be) atau Google Drive (/file/d/...). Video Drive harus dibagikan "Siapa saja yang memiliki link".');
                                }
                            })
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Keterangan singkat (opsional)')
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),
                        TextInput::make('position')
                            ->label('Urutan')
                            ->integer()
                            ->default(0)
                            ->minValue(0),
                        Toggle::make('is_pro')
                            ->label('Khusus Pro')
                            ->helperText('Mentee Gratis melihat judulnya dengan gembok dan tombol ke Toko.'),
                        Toggle::make('is_active')
                            ->label('Tampil')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * Daftar steps that can hold videos (config('journey.path')).
     *
     * @return array<string, string>
     */
    private static function stepOptions(): array
    {
        $keys = ['cerita', 'nyambung', 'mimpi', 'syarat', 'berkas', 'esai', 'tes', 'wawancara', 'lainnya', 'export', 'kirim', 'hasil'];

        return collect($keys)
            ->filter(fn (string $key): bool => is_array(config('journey.path.'.$key)))
            ->mapWithKeys(fn (string $key): array => [$key => (string) config('journey.path.'.$key.'.title', $key)])
            ->all();
    }
}

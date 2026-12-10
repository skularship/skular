<?php

namespace App\Filament\Resources\Events\Schemas;

use App\Enums\EventAudience;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Support\VideoEmbed;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Create/edit form schema of the Event resource. Times are entered in WIB
 * and stored in UTC.
 */
class EventForm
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
                Section::make('Acara')
                    ->description('Cukup isi judul, jenis, dan waktu. Sisanya opsional.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul')
                            ->required()
                            ->maxLength(150)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                if (blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            })
                            ->columnSpanFull(),
                        Select::make('type')
                            ->label('Jenis')
                            ->options(EventType::options())
                            ->required(),
                        Select::make('status')
                            ->label('Status')
                            ->options(EventStatus::options())
                            ->default(EventStatus::Draft->value)
                            ->helperText('Hanya Terbit yang tampil ke mentee.')
                            ->required(),
                        DateTimePicker::make('starts_at')
                            ->label('Mulai (WIB)')
                            ->timezone(Event::DISPLAY_TIMEZONE)
                            ->seconds(false)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, mixed $state): void {
                                if (blank($get('ends_at')) && filled($state)) {
                                    $set('ends_at', CarbonImmutable::parse((string) $state)->addHours(2)->format('Y-m-d H:i:s'));
                                }
                            })
                            ->required(),
                        DateTimePicker::make('ends_at')
                            ->label('Selesai (WIB)')
                            ->helperText('Otomatis 2 jam setelah mulai, ubah bila perlu.')
                            ->timezone(Event::DISPLAY_TIMEZONE)
                            ->seconds(false)
                            ->after('starts_at')
                            ->required(),
                        MarkdownEditor::make('description')
                            ->label('Deskripsi')
                            ->helperText('Markdown. Pakai sapaan "kamu".')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Link acara & rekaman')
                    ->description('Link YouTube atau Google Drive diputar langsung di halaman event Skular.')
                    ->schema([
                        TextInput::make('location_url')
                            ->label('Link Zoom/Meet')
                            ->helperText('Hanya tampil untuk mentee yang terdaftar, mulai H-1.')
                            ->url()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('stream_url')
                            ->label('Link live YouTube/Drive')
                            ->helperText('Diputar di halaman event untuk mentee terdaftar selama acara berjalan.')
                            ->url()
                            ->maxLength(255)
                            ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (filled($value) && VideoEmbed::url((string) $value) === null) {
                                    $fail('Pakai link YouTube (watch/live/youtu.be) atau Google Drive (/file/d/...).');
                                }
                            })
                            ->columnSpanFull(),
                        TextInput::make('recording_url')
                            ->label('Link rekaman')
                            ->helperText('Isi setelah acara. Link YouTube/Drive diputar langsung di website, link lain dibuka di tab baru.')
                            ->url()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Toggle::make('is_free_preview')
                            ->label('Pratinjau gratis')
                            ->helperText('Rekaman event khusus Pro ini bisa ditonton mentee Gratis sebagai contoh. Hanya satu event yang bisa ditandai.')
                            ->visible(fn (Get $get): bool => $get('audience') === EventAudience::Pro->value || $get('audience') === EventAudience::Pro)
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),

                Section::make('Lanjutan (opsional)')
                    ->description('Poster, alamat, kuota, siapa yang bisa daftar, pertanyaan pendaftaran.')
                    ->schema([
                        FileUpload::make('image_path')
                            ->label('Poster')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(2048)
                            ->disk(Event::IMAGE_DISK)
                            ->directory(Event::IMAGE_DIRECTORY)
                            ->visibility('public')
                            ->columnSpanFull(),
                        TextInput::make('slug')
                            ->label('Alamat (slug)')
                            ->helperText('Otomatis dari judul. Dipakai di URL /event/{slug}.')
                            ->alphaDash()
                            ->maxLength(150)
                            ->unique(Event::class, 'slug', ignoreRecord: true),
                        TextInput::make('capacity')
                            ->label('Kapasitas')
                            ->helperText('Kosongkan untuk tanpa batas.')
                            ->numeric()
                            ->minValue(1),
                        Select::make('audience')
                            ->label('Siapa yang bisa daftar')
                            ->options(EventAudience::options())
                            ->default(EventAudience::Semua->value)
                            ->live()
                            ->required(),
                        TextInput::make('invite_tag')
                            ->label('Tag undangan')
                            ->helperText('Hanya mentee dengan tag ini (diatur di menu Pengguna) yang bisa melihat dan mendaftar.')
                            ->alphaDash()
                            ->maxLength(64)
                            ->visible(fn (Get $get): bool => $get('audience') === EventAudience::Undangan->value || $get('audience') === EventAudience::Undangan)
                            ->required(fn (Get $get): bool => $get('audience') === EventAudience::Undangan->value || $get('audience') === EventAudience::Undangan),
                        Repeater::make('registration_questions')
                            ->label('Pertanyaan pendaftaran (pengganti Google Form)')
                            ->simple(
                                TextInput::make('question')
                                    ->label('Pertanyaan')
                                    ->maxLength(200)
                                    ->required(),
                            )
                            ->maxItems(Event::MAX_QUESTIONS)
                            ->defaultItems(0)
                            ->addActionLabel('Tambah pertanyaan')
                            ->helperText('Maksimal '.Event::MAX_QUESTIONS.' pertanyaan singkat, semuanya wajib dijawab saat mendaftar.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsible()
                    ->collapsed(),
            ]);
    }
}

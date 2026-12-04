<?php

namespace App\Filament\Resources\LandingAnnouncements\Schemas;

use App\Models\Event;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Create/edit form schema of the landing announcement resource.
 */
class LandingAnnouncementForm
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
                Section::make('Isi pengumuman')
                    ->description('Satu kalimat pendek di bar paling atas landing page. Kalau ada lebih dari satu, pesannya tampil bergantian. Tulis santai pakai "kamu", tanpa klaim lolos atau angka yang tidak ada sumbernya.')
                    ->schema([
                        TextInput::make('message')
                            ->label('Pesan')
                            ->placeholder('Contoh: Kelas live esai beasiswa hari Sabtu ini, gratis buat semua')
                            ->required()
                            ->maxLength(160)
                            ->columnSpanFull(),
                        TextInput::make('link_url')
                            ->label('Tautan (opsional)')
                            ->placeholder('/event atau https://...')
                            ->maxLength(500)
                            ->regex('/^(https?:\/\/\S+|\/(?!\/)\S*|#[\w-]+)$/i')
                            ->validationMessages(['regex' => 'Pakai alamat https://..., alamat yang diawali /, atau #bagian-halaman.'])
                            ->helperText('Boleh alamat lengkap https://..., halaman Skular yang diawali / (misalnya /faq), atau bagian landing (#cek-kesiapan).'),
                        TextInput::make('link_label')
                            ->label('Teks tautan')
                            ->placeholder('Cek di sini')
                            ->maxLength(40)
                            ->requiredWith('link_url'),
                    ])
                    ->columns(2),

                Section::make('Tayang')
                    ->description('Matikan untuk menyimpan sebagai draf. Waktu kosong berarti tayang terus selama aktif.')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Tampilkan di landing page')
                            ->default(true)
                            ->required(),
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required()
                            ->helperText('Angka lebih kecil tampil lebih dulu. Maksimal 5 pesan yang bergantian.'),
                        DateTimePicker::make('starts_at')
                            ->label('Mulai tayang (WIB)')
                            ->timezone(Event::DISPLAY_TIMEZONE)
                            ->seconds(false),
                        DateTimePicker::make('ends_at')
                            ->label('Berhenti tayang (WIB)')
                            ->timezone(Event::DISPLAY_TIMEZONE)
                            ->seconds(false)
                            ->after('starts_at'),
                    ])
                    ->columns(2),
            ]);
    }
}

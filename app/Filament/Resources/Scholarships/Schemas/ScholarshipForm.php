<?php

namespace App\Filament\Resources\Scholarships\Schemas;

use App\Contracts\ScholarshipImageServiceInterface;
use App\Contracts\ScholarshipLogoServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\CampusType;
use App\Enums\DoubleFunding;
use App\Enums\EducationLevel;
use App\Enums\FundingType;
use App\Enums\Gender;
use App\Enums\LocationScope;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipRequirement;
use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipStepKind;
use App\Enums\SpecialGroup;
use App\Enums\StudyField;
use App\Filament\Schemas\ListRepeater;
use App\Models\Module;
use App\Models\Scholarship;
use App\Models\ScholarshipStep;
use App\Support\LanguageScore;
use Carbon\CarbonInterface;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Create/edit form schema of the Beasiswa resource: a stage callout ("Hanya informasi" / "Sudah dipelajari") and
 * five tabs (Info, Benefit, Syarat, Jadwal, Tahapan khusus) so the product team fills a scholarship in minutes, next
 * to a live "Pratinjau mentee" card (revisi 2026-12-10).
 */
class ScholarshipForm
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
                Callout::make(fn (?Scholarship $record): string => ($record->knowledge_status ?? ScholarshipKnowledge::Info) === ScholarshipKnowledge::Learned
                    ? 'Tahap: Sudah dipelajari'
                    : 'Tahap: Hanya informasi')
                    ->description(fn (?Scholarship $record): string => ($record->knowledge_status ?? ScholarshipKnowledge::Info) === ScholarshipKnowledge::Learned
                        ? 'Tahapan khusus sudah dibuat atau dicek tim. AI tidak akan mengubahnya lagi.'
                        : 'Cukup isi tab Info, Benefit, dan Syarat. Saat mentee pertama memilih beasiswa ini, AI menyusun Tahapan khusus dan langsung menyimpannya. Cek hasilnya di tab Tahapan khusus, lalu tekan "Tandai sudah dipelajari". Mentee tidak pernah melihat tahap ini.')
                    ->color(fn (?Scholarship $record): string => ($record->knowledge_status ?? ScholarshipKnowledge::Info) === ScholarshipKnowledge::Learned ? 'success' : 'warning')
                    ->columnSpanFull(),

                // Revisi 2026-12-10 (Farhan): edit and see the mentee view at once; the preview follows the unsaved form.
                Grid::make(['default' => 1, 'xl' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Tabs::make('Beasiswa')
                            ->persistTabInQueryString()
                            ->columnSpan(['default' => 1, 'xl' => 2])
                            ->tabs([
                                Tab::make('Info')
                                    ->icon('heroicon-o-information-circle')
                                    ->schema([
                                        TextInput::make('scholarship_name')
                                            ->label('Nama beasiswa')
                                            ->required()
                                            ->maxLength(255)
                                            ->columnSpanFull(),
                                        TextInput::make('institution')
                                            ->label('Institusi penyelenggara')
                                            ->maxLength(255),
                                        Select::make('level')
                                            ->label('Jenjang')
                                            ->options(EducationLevel::class)
                                            ->required(),
                                        Select::make('scope')
                                            ->label('Cakupan')
                                            ->options(LocationScope::studyDestinationOptions())
                                            ->helperText('Dalam atau luar negeri. Pendanaan diisi di tab Benefit.'),
                                        TextInput::make('location')
                                            ->label('Lokasi / negara tujuan')
                                            ->maxLength(255),
                                        Select::make('cluster_id')
                                            ->label('Cluster bidang')
                                            ->relationship('cluster', 'name')
                                            ->searchable()
                                            ->preload(),
                                        TextInput::make('link')
                                            ->label('Link situs resmi')
                                            ->url()
                                            ->maxLength(255),
                                        Select::make('status')
                                            ->label('Status')
                                            ->options(ScholarshipStatus::class)
                                            ->default(ScholarshipStatus::Draft->value)
                                            ->required(),
                                        FileUpload::make('image_path')
                                            ->label('Gambar kartu (opsional)')
                                            ->image()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(ScholarshipImageServiceInterface::MAX_UPLOAD_KB)
                                            ->disk(ScholarshipImageServiceInterface::DISK)
                                            ->directory(ScholarshipImageServiceInterface::DIRECTORY)
                                            ->visibility('public')
                                            // The 5 MB upload is downscaled to a small WebP and
                                            // the original is discarded (see ScholarshipImageService).
                                            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(ScholarshipImageServiceInterface::class)->store($file))
                                            ->helperText('JPG, PNG, atau WebP, maksimal 5 MB. Otomatis diperkecil. Untuk logo pakai kolom Logo beasiswa di bawah.')
                                            ->columnSpanFull(),
                                        // Keputusan Farhan 2026-12-05: the AI takes the logo from the official page by default;
                                        // an upload here wins and is never replaced automatically (logo_source = admin).
                                        FileUpload::make('logo_path')
                                            ->label('Logo beasiswa')
                                            ->image()
                                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                            ->maxSize(ScholarshipLogoServiceInterface::MAX_KB)
                                            ->disk(ScholarshipLogoServiceInterface::DISK)
                                            ->directory(ScholarshipLogoServiceInterface::DIRECTORY)
                                            ->visibility('public')
                                            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(ScholarshipLogoServiceInterface::class)->storeUpload($file))
                                            ->helperText(fn (?Scholarship $record): string => match ($record?->logo_source) {
                                                ScholarshipLogoServiceInterface::SOURCE_AI => 'Diambil AI dari '.Str::limit((string) $record->logo_source_url, 80).'. Cek dulu; kalau salah, unggah logo yang benar atau hapus.',
                                                ScholarshipLogoServiceInterface::SOURCE_ADMIN => 'Diunggah tim. AI tidak akan menggantinya.',
                                                default => 'Kosong = AI mengambil logo dari situs resmi saat beasiswa diriset, atau klik "Ambil logo dari situs". PNG/JPG/WebP maks 1 MB, latar transparan lebih rapi. Logo tampil kecil untuk identifikasi, selalu dengan catatan Skular tidak berafiliasi.',
                                            })
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),

                                Tab::make('Benefit')
                                    ->icon('heroicon-o-gift')
                                    ->schema([
                                        Select::make('funding_type')
                                            ->label('Pendanaan')
                                            ->options(FundingType::class),
                                        TextInput::make('funding_summary')
                                            ->label('Benefit singkat di kartu')
                                            ->maxLength(120)
                                            ->placeholder('Contoh: Kuliah gratis + Rp3 jt/bulan')
                                            ->helperText('Tampil di bawah nama beasiswa. Angka atau teks singkat.'),
                                        TextInput::make('benefit_value')
                                            ->label('Total nilai benefit (Rp)')
                                            ->integer()
                                            ->minValue(0)
                                            ->maxValue(1000000000000)
                                            ->helperText('Dipakai untuk urutan "Benefit terbesar". Tampil ke mentee hanya bila "Ketepatan angka" diisi.'),
                                        // Besaran dana (permintaan Farhan 2026-12-09): the figure mentees see on the detail page.
                                        Section::make('Besaran dana di halaman beasiswa')
                                            ->description('Angka pasti, rentang, atau perkiraan. Kosong = mentee hanya melihat jenis pendanaan. Riset AI hanya mengisi angka yang kutipannya ketemu di sumber.')
                                            ->schema([
                                                TextInput::make('benefit_value_max')
                                                    ->label('Batas atas total (Rp, bila rentang)')
                                                    ->integer()
                                                    ->minValue(0)
                                                    ->maxValue(1000000000000),
                                                Select::make('funding_precision')
                                                    ->label('Ketepatan angka total')
                                                    ->options(['exact' => 'Angka pasti', 'around' => 'Perkiraan (tampil dengan ±)'])
                                                    ->placeholder('Total tidak ditampilkan'),
                                                TextInput::make('funding_basis')
                                                    ->label('Dasar total')
                                                    ->maxLength(80)
                                                    ->placeholder('Contoh: per tahun, selama studi'),
                                                TextInput::make('funding_year')
                                                    ->label('Tahun data')
                                                    ->integer()
                                                    ->minValue(2015)
                                                    ->maxValue(2100),
                                                Repeater::make('funding_breakdown')
                                                    ->label('Rincian dana')
                                                    ->defaultItems(0)
                                                    ->schema([
                                                        TextInput::make('label')->label('Komponen')->required()->maxLength(80)->placeholder('Biaya hidup'),
                                                        TextInput::make('amount')->label('Jumlah')->integer()->minValue(1)->required(),
                                                        TextInput::make('amount_max')->label('Batas atas (bila rentang)')->integer()->minValue(1),
                                                        Select::make('unit')->label('Per')->options(['bulan' => 'per bulan', 'semester' => 'per semester', 'tahun' => 'per tahun', 'sekali' => 'sekali', 'total' => 'total']),
                                                        TextInput::make('currency')->label('Mata uang')->default('IDR')->maxLength(3)->placeholder('IDR'),
                                                        TextInput::make('source_url')->label('Sumber')->url()->maxLength(500),
                                                        TextInput::make('note')->label('Catatan')->maxLength(120)->columnSpanFull(),
                                                        TextInput::make('confirmations')->label('Jumlah sumber sepakat')->integer()->minValue(1)->default(1),
                                                        Hidden::make('origin')->default('admin'),
                                                    ])
                                                    ->columns(3)
                                                    ->collapsible()
                                                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                                                    ->addActionLabel('Tambah komponen dana')
                                                    ->columnSpanFull(),
                                                Select::make('funding_source')
                                                    ->label('Status besaran dana')
                                                    ->options(['ai' => 'Diisi AI (boleh diperbarui riset)', 'admin' => 'Sudah dicek tim (dikunci)'])
                                                    ->placeholder('Belum diisi'),
                                            ])
                                            ->columns(2)
                                            ->collapsed()
                                            ->columnSpanFull(),
                                        ListRepeater::make(
                                            name: 'key_benefits',
                                            addItemLabel: 'Tambah benefit',
                                            placeholder: 'Contoh: Biaya kuliah penuh',
                                            label: 'Benefit utama',
                                        )->columnSpanFull(),
                                        ListRepeater::make(
                                            name: 'values_sought',
                                            addItemLabel: 'Tambah nilai',
                                            placeholder: 'Contoh: Kepemimpinan',
                                            label: 'Nilai yang dicari (bukan syarat mutlak)',
                                        )->columnSpanFull(),
                                    ])
                                    ->columns(3),

                                Tab::make('Syarat')
                                    ->icon('heroicon-o-clipboard-document-check')
                                    ->schema([
                                        CheckboxList::make('requirement_tags')
                                            ->label('Syarat dokumen & tes')
                                            ->options(ScholarshipRequirement::options())
                                            ->columns(3)
                                            ->bulkToggleable()
                                            ->helperText('Dipakai filter "Syarat" dan urutan "Syarat paling sedikit" di halaman Beasiswa.')
                                            ->columnSpanFull(),
                                        Toggle::make('sktm_require')
                                            ->label('Wajib SKTM/KHI')
                                            ->default(false),
                                        TextInput::make('minimum_value')
                                            ->label('IPK minimum')
                                            // Same 0–4 scale as the mentee profile (ProfilingRules)
                                            // and the decimal(3,2) column.
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(4)
                                            ->step(0.01)
                                            ->rule('decimal:0,2')
                                            ->helperText('Skala 0–4. Kosongkan bila tidak ada batas.'),
                                        TextInput::make('minimum_report')
                                            ->label('Nilai rapor minimum')
                                            // Keputusan Farhan 2026-12-08: school / first semester mentees answer the
                                            // report grade, so SMP/SMA scholarships set this instead of an IPK.
                                            ->integer()
                                            ->minValue(0)
                                            ->maxValue(100)
                                            ->helperText('Skala 0-100, untuk beasiswa SMP/SMA atau mahasiswa baru. Kosongkan bila tidak ada batas.'),
                                        TextInput::make('maximum_age')
                                            ->label('Usia maksimal (tahun)')
                                            ->integer()
                                            ->minValue(1)
                                            ->maxValue(100),
                                        Select::make('gender')
                                            ->label('Khusus jenis kelamin')
                                            ->options(Gender::class)
                                            ->placeholder('Semua')
                                            ->helperText('Isi hanya bila tertulis di sumber resmi (mis. khusus perempuan).'),
                                        TextInput::make('min_semester')
                                            ->label('Semester minimal pendaftar')
                                            ->integer()
                                            ->minValue(1)
                                            ->maxValue(14)
                                            ->helperText('Untuk mahasiswa aktif. Kosongkan bila tidak ada batas.'),
                                        TextInput::make('max_semester')
                                            ->label('Semester maksimal pendaftar')
                                            ->integer()
                                            ->minValue(1)
                                            ->maxValue(14)
                                            ->gte('min_semester')
                                            ->helperText('Kosongkan bila tidak ada batas.'),
                                        Section::make('Syarat kelayakan (dipakai pencocokan)')
                                            ->description('Diisi AI riset dari situs resmi bila kosong. Pilih "Sudah dicek tim" agar AI tidak mengubahnya lagi. Kosong = tidak dibatasi.')
                                            ->schema([
                                                CheckboxList::make('study_fields')
                                                    ->label('Rumpun jurusan yang boleh daftar')
                                                    ->options(StudyField::options())
                                                    ->columns(3)
                                                    ->bulkToggleable()
                                                    ->helperText('STEM = Sains, Teknologi, Teknik. Kosongkan bila semua jurusan boleh.')
                                                    ->columnSpanFull(),
                                                CheckboxList::make('campus_types')
                                                    ->label('Jenis kampus yang boleh')
                                                    ->options(CampusType::scholarshipOptions())
                                                    ->columns(3)
                                                    ->columnSpanFull(),
                                                TagsInput::make('campuses')
                                                    ->label('Hanya kampus tertentu')
                                                    ->placeholder('mis. Universitas Gadjah Mada (UGM)')
                                                    ->helperText('Tulis nama lengkap + singkatan dalam kurung. Kosongkan bila semua kampus boleh.')
                                                    ->columnSpanFull(),
                                                Select::make('provinces')
                                                    ->label('Hanya dari provinsi')
                                                    ->multiple()
                                                    ->options(array_combine((array) config('regions.provinces'), (array) config('regions.provinces')))
                                                    ->searchable()
                                                    ->helperText('Untuk beasiswa pemda. Kosongkan bila terbuka untuk semua provinsi.'),
                                                // Permintaan Farhan 2026-12-11: destination country, double funding, disability lane.
                                                Select::make('destination_countries')
                                                    ->label('Negara tujuan kuliah')
                                                    ->multiple()
                                                    ->options(array_combine((array) config('regions.countries'), (array) config('regions.countries')))
                                                    ->searchable()
                                                    ->helperText('Hanya bila programnya di negara tertentu. Kosongkan untuk dalam negeri atau banyak negara (mis. LPDP).'),
                                                Select::make('double_funding')
                                                    ->label('Double funding')
                                                    ->options(DoubleFunding::options())
                                                    ->placeholder('Sumber tidak menyebut')
                                                    ->helperText('Isi hanya bila tertulis di sumber resmi.'),
                                                Toggle::make('disability_lane')
                                                    ->label('Ada jalur/kuota disabilitas')
                                                    ->helperText('Jalur afirmasi di samping jalur umum. Bila KHUSUS disabilitas, centang di "Khusus kelompok".'),
                                                // Revisi 2026-12-10: school grade / graduates, language minimums, exclusive groups.
                                                CheckboxList::make('school_grades')
                                                    ->label('Hanya untuk kelas (belum lulus)')
                                                    ->options(array_combine(range(7, 12), array_map(fn (int $grade): string => 'Kelas '.$grade, range(7, 12))))
                                                    ->columns(6)
                                                    ->helperText('Mis. khusus kelas 12. Kosongkan bila tidak dibatasi.')
                                                    ->columnSpanFull(),
                                                TextInput::make('max_graduate_years')
                                                    ->label('Lulusan maksimal (tahun)')
                                                    ->integer()
                                                    ->minValue(0)
                                                    ->maxValue(10)
                                                    ->helperText('Mis. "lulusan 2 tahun terakhir" = 2, lulusan tahun ini = 0. Kosong + kelas diisi = lulusan tidak boleh.'),
                                                CheckboxList::make('special_groups')
                                                    ->label('Khusus kelompok')
                                                    ->options(SpecialGroup::options())
                                                    ->columns(3)
                                                    ->helperText('Hanya bila beasiswa ini KHUSUS kelompok itu (bukan jalur afirmasi di samping jalur umum).')
                                                    ->columnSpanFull(),
                                                Section::make('Skor bahasa minimal')
                                                    ->description('Isi yang tertulis di sumber resmi. Salah satu cukup. Kosongkan bila tidak diminta.')
                                                    ->schema(array_map(
                                                        fn (string $key, array $test): TextInput => TextInput::make('language_minimums.'.$key)
                                                            ->label($test['label'])
                                                            ->numeric()
                                                            ->minValue($test['min'])
                                                            ->maxValue($test['max']),
                                                        array_keys(LanguageScore::TESTS),
                                                        LanguageScore::TESTS,
                                                    ))
                                                    ->columns(5)
                                                    ->columnSpanFull(),
                                                Select::make('eligibility_source')
                                                    ->label('Status syarat kelayakan')
                                                    ->options(['ai' => 'Diisi AI (boleh diperbarui riset)', 'admin' => 'Sudah dicek tim (dikunci)'])
                                                    ->placeholder('Belum dicek')
                                                    ->helperText('Beasiswa yang belum dicek tidak pernah tampil "Sangat Cocok" ke mentee.'),
                                            ])
                                            ->columns(2)
                                            ->columnSpanFull(),
                                        TextInput::make('estimated_quota')
                                            ->label('Estimasi kuota')
                                            // Upper bound of the unsigned int column.
                                            ->integer()
                                            ->minValue(1)
                                            ->maxValue(4294967295),
                                        Section::make('Tahap seleksi di jalan Daftar')
                                            ->description('Tanpa esai/motlet dan wawancara, mentee langsung mulai dari "Seleksi Berkas". Selama tahap "Hanya informasi", AI boleh menyesuaikan tiga saklar ini.')
                                            ->schema([
                                                Toggle::make('requires_essay')
                                                    ->label('Ada esai / motivation letter')
                                                    ->default(true),
                                                Toggle::make('requires_interview')
                                                    ->label('Ada wawancara')
                                                    ->default(true),
                                                Toggle::make('requires_language_test')
                                                    ->label('Butuh skor tes bahasa')
                                                    ->default(true),
                                                TextInput::make('video_url')
                                                    ->label('Video materi beasiswa (opsional)')
                                                    ->url()
                                                    ->maxLength(500)
                                                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                                        if (filled($value) && Module::youtubeVideoId((string) $value) === null) {
                                                            $fail('Gunakan link video YouTube, misalnya https://youtu.be/xxxxxxxxxxx.');
                                                        }
                                                    })
                                                    ->helperText('Link YouTube. Tampil di "Seleksi Berkas".')
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(3)
                                            ->columnSpanFull(),
                                        // Revisi 2026-12-05: the berkas checklist mentees see. The AI fills it only with
                                        // documents it can quote from an official source; when it cannot, mentees see
                                        // "Coming soon" and the team writes it here. Once saved here, the AI never replaces it.
                                        Section::make('Checklist berkas (yang dilihat mentee)')
                                            ->description(fn (?Scholarship $record): string => match ($record?->research_status) {
                                                ScholarshipResearchServiceInterface::STATUS_ADMIN => 'Semua berkas sudah dicek tim dan dikunci. AI tidak akan menimpa daftar ini. Kosongkan semua baris bila ingin AI meriset ulang.',
                                                ScholarshipResearchServiceInterface::STATUS_UNVERIFIED => 'AI belum menemukan berkas apa pun (situs tidak terbaca). Mentee melihat "Berkasnya belum ketemu". Susun daftarnya di sini bila perlu.',
                                                'done' => 'Disusun AI hanya dari kutipan sumber yang terbaca. Cocokkan tiap berkas dengan sumbernya, lalu nyalakan "Sudah dicek tim" agar terkunci dari AI. Baris yang salah: hapus. Baris baru dari tim otomatis terkunci.',
                                                default => 'Belum diriset. AI akan menyusunnya saat detail beasiswa pertama kali dibuka, atau isi sendiri di sini.',
                                            })
                                            ->schema([
                                                Repeater::make('research_documents')
                                                    ->hiddenLabel()
                                                    ->schema([
                                                        Hidden::make('key'),
                                                        Hidden::make('source_quote'),
                                                        Toggle::make('verified')
                                                            ->label('Sudah dicek tim (kunci dari AI)')
                                                            ->helperText(fn (Get $get): ?string => filled($get('source_quote')) ? 'Kutipan sumber: "'.$get('source_quote').'"' : null)
                                                            ->inline(false)
                                                            ->columnSpanFull(),
                                                        TextInput::make('name')->label('Nama berkas')->required()->maxLength(80),
                                                        Toggle::make('required')->label('Wajib')->default(true)->inline(false),
                                                        Textarea::make('detail')->label('Keterangan (format, legalisir, ukuran)')->rows(2)->maxLength(300)->columnSpanFull(),
                                                        TextInput::make('example')->label('Contoh')->maxLength(300),
                                                        TextInput::make('source_url')->label('Sumber (link resmi)')->url()->maxLength(500),
                                                    ])
                                                    ->columns(2)
                                                    ->collapsible()
                                                    ->reorderable()
                                                    ->itemLabel(fn (array $state): string => trim((string) ($state['name'] ?? '')) !== ''
                                                        ? (string) $state['name'].(filled($state['key'] ?? null) && ! (bool) ($state['verified'] ?? false) ? '  (AI, belum dicek)' : '  (dicek tim)')
                                                        : 'Berkas baru')
                                                    ->addActionLabel('Tambah berkas')
                                                    ->defaultItems(0),
                                            ])
                                            ->collapsible()
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(4),

                                Tab::make('Jadwal')
                                    ->icon('heroicon-o-calendar-days')
                                    ->schema([
                                        DatePicker::make('opening_date')
                                            ->label('Tanggal dibuka'),
                                        DatePicker::make('closing_date')
                                            ->label('Tanggal ditutup')
                                            ->afterOrEqual(fn (Get $get): ?string => filled($get('opening_date')) ? 'opening_date' : null)
                                            ->validationMessages(['after_or_equal' => 'Tanggal ditutup tidak boleh sebelum tanggal dibuka.']),
                                        Select::make('usual_open_month')
                                            ->label('Biasanya buka bulan')
                                            ->helperText('Untuk Kalender Beasiswa bila tanggal tahun ini belum diumumkan.')
                                            ->options(collect(range(1, 12))->mapWithKeys(fn (int $month): array => [$month => ($date = now()->setDate(2026, $month, 1)->locale('id')) instanceof CarbonInterface ? $date->translatedFormat('F') : (string) $month])->all()),
                                        DatePicker::make('verification_date')
                                            ->label('Tanggal verifikasi')
                                            ->afterOrEqual(fn (Get $get): ?string => filled($get('opening_date')) ? 'opening_date' : null)
                                            ->validationMessages(['after_or_equal' => 'Tanggal verifikasi tidak boleh sebelum tanggal dibuka.']),
                                        Textarea::make('note')
                                            ->label('Catatan (tampil di halaman detail beasiswa dan dibaca AI saat menyusun tahapan)')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(3),

                                Tab::make('Tahapan khusus')
                                    ->icon('heroicon-o-map')
                                    ->badge(fn (?Scholarship $record): ?string => $record?->steps()->where('source', ScholarshipStep::SOURCE_AI)->whereNull('verified_at')->exists() ? 'Cek AI' : null)
                                    ->badgeColor('warning')
                                    ->schema([
                                        Repeater::make('steps')
                                            ->relationship('steps')
                                            ->hiddenLabel()
                                            ->orderColumn('position')
                                            ->reorderable()
                                            ->collapsible()
                                            ->cloneable()
                                            ->itemLabel(fn (array $state): string => trim((string) ($state['title'] ?? '')) !== ''
                                                ? (string) $state['title'].(($state['source'] ?? '') === ScholarshipStep::SOURCE_AI && blank($state['verified_at'] ?? null) ? '  (AI, belum dicek)' : '')
                                                : 'Tahap baru')
                                            ->defaultItems(0)
                                            ->addActionLabel('Tambah tahap')
                                            ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => [...$data, 'source' => ScholarshipStep::SOURCE_TEAM])
                                            ->schema([
                                                Hidden::make('source'),
                                                // Verifikasi bertahap (keputusan Farhan 2026-12-08): one verified stage locks the stages from the AI.
                                                Toggle::make('verified_at')
                                                    ->label('Sudah dicek tim (kunci tahapan dari AI)')
                                                    ->helperText(fn (Get $get): string => filled($get('source_quote')) ? 'Kutipan sumber: "'.$get('source_quote').'"' : 'AI tidak menemukan kutipan sumber untuk tahap ini.')
                                                    ->visible(fn (Get $get): bool => ($get('source') ?? ScholarshipStep::SOURCE_TEAM) === ScholarshipStep::SOURCE_AI)
                                                    ->formatStateUsing(fn (mixed $state): bool => filled($state))
                                                    ->dehydrateStateUsing(fn (mixed $state): ?string => (bool) $state ? now()->toDateTimeString() : null)
                                                    ->inline(false)
                                                    ->columnSpanFull(),
                                                Hidden::make('source_quote'),
                                                Select::make('kind')
                                                    ->label('Jenis')
                                                    ->options(ScholarshipStepKind::class)
                                                    ->default(ScholarshipStepKind::Berkas->value)
                                                    ->required(),
                                                TextInput::make('title')
                                                    ->label('Judul tahap')
                                                    ->required()
                                                    ->maxLength(160),
                                                TextInput::make('timing')
                                                    ->label('Kapan')
                                                    ->maxLength(120)
                                                    ->placeholder('Contoh: Minggu ke-2 setelah berkas ditutup'),
                                                // Keputusan Farhan 2026-12-08: the Daftar path puts after-submit stages after "Kirim".
                                                Select::make('after_submit')
                                                    ->label('Terjadi kapan?')
                                                    ->options([0 => 'Disiapkan sebelum kirim', 1 => 'Setelah kirim pendaftaran'])
                                                    ->placeholder('Otomatis dari jenis tahap')
                                                    ->formatStateUsing(fn (mixed $state): ?int => $state === null || $state === '' ? null : (int) (bool) $state)
                                                    ->dehydrateStateUsing(fn (mixed $state): ?bool => $state === null || $state === '' ? null : (bool) (int) $state)
                                                    ->helperText('Wawancara, LGD, dan tes seleksi biasanya setelah kirim.'),
                                                TextInput::make('source_url')
                                                    ->label('Sumber (URL)')
                                                    ->url()
                                                    ->maxLength(2048),
                                                Textarea::make('body')
                                                    ->label('Yang dikerjakan (1-2 kalimat santai)')
                                                    ->rows(2)
                                                    ->maxLength(600)
                                                    ->columnSpanFull(),
                                                Textarea::make('example')
                                                    ->label('Contoh hasil yang sudah terisi bagus')
                                                    ->rows(3)
                                                    ->maxLength(900)
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(3)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        View::make('filament.scholarships.mentee-preview')
                            ->columnSpan(1),
                    ]),
            ]);
    }
}

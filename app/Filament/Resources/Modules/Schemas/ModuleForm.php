<?php

namespace App\Filament\Resources\Modules\Schemas;

use App\Contracts\ModuleReadinessServiceInterface;
use App\Contracts\RichContentRendererInterface;
use App\Data\ModuleReadinessCheckData;
use App\Enums\BrainstormQuestionType;
use App\Enums\MaterialFormat;
use App\Enums\ModuleCategory;
use App\Enums\ModuleType;
use App\Filament\RichEditor\FontFamilyPlugin;
use App\Filament\RichEditor\FontSizePlugin;
use App\Filament\Schemas\ListRepeater;
use App\Models\Module;
use App\Models\ModuleCoreSection;
use App\Models\PracticeForm;
use App\Services\BrainstormingConfigService;
use App\Support\MaterialStyles;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * The curriculum editor for a single module.
 *
 * Fields are grouped by the part of the mentee experience they feed, labels
 * use curriculum language instead of database language, and the completeness
 * checklist is computed from stored data so it can never claim something is
 * finished when it is not.
 */
class ModuleForm
{
    /**
     * Short Markdown cheat sheet shown under the material editors.
     */
    private const MARKDOWN_HINT = 'Format: "# Judul" (hijau), "## Subjudul", "### Sub-bagian", **tebal** untuk poin utama, "- " untuk daftar, "> " untuk kutipan. Teks biasa tetap tampil rapi.';

    /**
     * Build a Markdown editor for curriculum material.
     *
     * Markdown (not RichEditor HTML) keeps old plain-text material valid and
     * keeps the AI prompts that read these fields free of markup noise. The
     * mentee view renders it with RichContentRenderer (raw HTML stripped).
     *
     * @param  string  $name  Column name.
     * @return MarkdownEditor The configured editor.
     */
    private static function materialEditor(string $name): MarkdownEditor
    {
        return MarkdownEditor::make($name)
            ->toolbarButtons([
                ['heading', 'bold', 'italic', 'link'],
                ['bulletList', 'orderedList', 'blockquote'],
                ['undo', 'redo'],
            ])
            ->fileAttachments(false)
            ->columnSpanFull();
    }

    /**
     * Build the WYSIWYG editor for one Inti Materi column body.
     *
     * Stores sanitizable HTML. Text colors and fonts are limited to the
     * whitelist in config/content.php (no custom colors, no uploads), and the
     * content area uses the mentee .sk-prose style through the
     * "sk-material-editor" wrapper class, so the admin sees what mentees see.
     * A legacy Markdown body is converted to HTML only in the form state; the
     * database keeps it unchanged until the module is saved.
     *
     * @return RichEditor The configured editor.
     */
    private static function coreSectionEditor(): RichEditor
    {
        $text_colors = [];

        foreach (MaterialStyles::textColors() as $key => $color) {
            $text_colors[$key] = TextColor::make($color['label'], $color['color']);
        }

        return RichEditor::make('body')
            ->label('Isi')
            ->placeholder('Tulis dengan sapaan "kamu" dan kalimat sederhana.')
            ->required()
            ->toolbarButtons([
                ['undo', 'redo'],
                ['h2', 'h3'],
                ['bold', 'italic', 'underline'],
                ['bulletList', 'orderedList'],
                [FontSizePlugin::toolbarGroup(), FontFamilyPlugin::toolbarGroup(), 'textColor', 'highlight'],
                ['blockquote', 'horizontalRule', 'table', 'link'],
                ['clearFormatting'],
            ])
            ->textColors($text_colors)
            ->customTextColors(false)
            ->plugins([FontFamilyPlugin::make(), FontSizePlugin::make()])
            ->linkProtocols(['http', 'https', 'mailto'])
            ->extraInputAttributes(['class' => 'sk-material-editor'])
            ->minHeight('14rem')
            ->formatStateUsing(fn (mixed $state, mixed $record): mixed => $record instanceof ModuleCoreSection && $record->body_format === MaterialFormat::Markdown
                ? app(RichContentRendererInterface::class)->markdownToEditorHtml($record->body)
                : $state)
            ->helperText('Pakai Subjudul (H2/H3) untuk memecah bagian. Tebalkan label di awal poin, contoh "Label: penjelasan". Ukuran huruf, jenis huruf, dan warna ada di toolbar; pakai untuk penekanan, jangan untuk seluruh paragraf.')
            ->columnSpanFull();
    }

    /**
     * Record that a column body was saved from the rich editor.
     *
     * @param  array<string, mixed>  $data  Repeater item data.
     * @return array<string, mixed> Item data with body_format set to html.
     */
    private static function markAsHtml(array $data): array
    {
        return [...$data, 'body_format' => MaterialFormat::Html->value];
    }

    /**
     * Determine whether the selected module category is Template.
     *
     * The Select state may arrive as the enum instance or its raw value, so
     * both are accepted.
     */
    private static function isTemplate(Get $get): bool
    {
        $category = $get('category');

        if ($category instanceof ModuleCategory) {
            return $category === ModuleCategory::Template;
        }

        return $category === ModuleCategory::Template->value;
    }

    /**
     * Explain what the selected curriculum category means for mentees.
     *
     * The wording mirrors the business rules: Inti is filled once and reused by
     * every scholarship, Template belongs to one scholarship, and Perpustakaan
     * is optional training that never gates a path.
     */
    private static function categoryHint(Get $get): string
    {
        $category = $get('category');

        return match (true) {
            $category instanceof ModuleCategory => self::hintFor($category),
            $category === ModuleCategory::Template->value => self::hintFor(ModuleCategory::Template),
            $category === ModuleCategory::Perpustakaan->value => self::hintFor(ModuleCategory::Perpustakaan),
            default => self::hintFor(ModuleCategory::Inti),
        };
    }

    /**
     * Get the contextual sentence of a single category.
     */
    private static function hintFor(ModuleCategory $category): string
    {
        return match ($category) {
            ModuleCategory::Inti => 'Modul Inti bersifat umum: dipakai bersama oleh semua jalur beasiswa. Mentee hanya menyelesaikannya sekali dan progresnya tetap selesai saat berpindah beasiswa.',
            ModuleCategory::Template => 'Modul Template disiapkan untuk satu beasiswa. Progresnya tidak berpindah ke beasiswa lain, dan modul ini tidak tampil pada jalur beasiswa yang tidak dipilih mentee.',
            ModuleCategory::Perpustakaan => 'Modul Perpustakaan adalah materi pendukung lintas beasiswa. Modul ini tidak otomatis menjadi syarat penyelesaian jalur beasiswa mana pun.',
        };
    }

    /**
     * Determine whether the selected brainstorming input type needs options.
     */
    private static function brainstormingTypeHasOptions(Get $get): bool
    {
        $type = $get('type');

        if ($type instanceof BrainstormQuestionType) {
            return $type->hasOptions();
        }

        return BrainstormQuestionType::tryFrom((string) $type)?->hasOptions() ?? false;
    }

    /**
     * Show a short preview so curriculum editors can sanity-check a question.
     */
    private static function brainstormingPreview(Get $get): string
    {
        $question = trim((string) ($get('question') ?? ''));

        if ($question === '') {
            return 'Pratinjau: teks pertanyaan belum diisi.';
        }

        $options = $get('options');
        $count = is_array($options) ? count($options) : 0;

        return 'Pratinjau: '.$question.($count > 0 ? ' ('.$count.' pilihan jawaban)' : ' (tanpa pilihan jawaban)');
    }

    /**
     * Add every curriculum section of the module editor to the schema.
     *
     * @param  Schema  $schema  The schema to configure.
     * @return Schema The configured schema.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('1. Informasi dasar')
                    ->description('Identitas modul dan posisinya pada jalur belajar mentee.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul modul')
                            ->placeholder('Contoh: Menyusun Esai Motivasi yang Kuat')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('fase_id')
                            ->label('Fase belajar')
                            ->relationship('fase', 'title')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText('Fase mengelompokkan modul. Urutan fase menentukan urutan jalur belajar.'),
                        TextInput::make('modul_order')
                            ->label('Urutan di dalam fase')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->helperText('Angka lebih kecil tampil lebih dulu.'),
                        Select::make('category')
                            ->label('Tipe modul')
                            ->options(ModuleCategory::class)
                            ->default(ModuleCategory::Inti->value)
                            ->required()
                            ->live()
                            ->helperText('Inti: untuk semua mentee. Template: hanya untuk beasiswa tertentu. Perpustakaan: pelatihan tambahan lintas beasiswa.'),
                        Toggle::make('is_tryout_theory')
                            ->label('Modul teori Try Out (khusus Pro, disembunyikan dari Latihan)')
                            ->helperText('Hanya dibaca lewat halaman Teori Try Out dan oleh mentor AI Try Out. Tidak bisa dibuka sebagai modul biasa (tanpa Quick Question, praktik, atau checkpoint).')
                            ->visible(fn (Get $get): bool => $get('category') === ModuleCategory::Perpustakaan || $get('category') === ModuleCategory::Perpustakaan->value)
                            ->columnSpanFull(),
                        Toggle::make('is_ai_evaluated')
                            ->label('Nilai jawaban praktik dengan feedback AI')
                            ->default(true)
                            ->live()
                            ->helperText('Aktif: jawaban latihan praktik dinilai AI dan diberi saran perbaikan sebelum checkpoint terbuka. Nonaktif: jawaban langsung disimpan ke database tanpa diproses AI (AI Mentor & Brainstorming tetap berjalan sesuai isi modul).')
                            ->hidden(fn (Get $get): bool => (bool) $get('is_tryout_theory'))
                            ->columnSpanFull(),
                        Select::make('scholarship_id')
                            ->label('Beasiswa terkait')
                            ->relationship('scholarship', 'scholarship_name')
                            ->searchable()
                            ->preload()
                            ->required(self::isTemplate(...))
                            ->visible(self::isTemplate(...))
                            ->helperText('Hanya modul Template yang terhubung ke satu beasiswa. Progres modul ini disimpan terpisah untuk setiap beasiswa.'),
                        Text::make(fn (Get $get): string => self::categoryHint($get))
                            ->color('gray')
                            ->columnSpanFull(),
                        Select::make('type')
                            ->label('Format penyajian')
                            ->options(ModuleType::class)
                            ->default(ModuleType::Reading->value)
                            ->required()
                            ->helperText('Menandai bentuk utama modul untuk mentee dan admin lain.'),
                        TextInput::make('duration')
                            ->label('Estimasi durasi (menit)')
                            ->numeric()
                            ->minValue(1)
                            ->helperText('Tampil pada bagian pembukaan modul.'),
                        Textarea::make('goal')
                            ->label('Tujuan pembelajaran')
                            ->placeholder('Contoh: Mentee mampu menulis paragraf pembuka esai yang spesifik dan terukur.')
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText('Ditampilkan pada pembukaan modul agar mentee tahu hasil yang diharapkan.'),
                    ])
                    ->columns(2),

                Section::make('2. Kata pengantar')
                    ->description('Orientasi singkat sebelum mentee mengerjakan latihan praktik dan quick question. Kosongkan bila modul tidak memerlukannya.')
                    ->schema([
                        self::materialEditor('introduction')
                            ->label('Kata pengantar modul')
                            ->placeholder('Contoh: Sebelum berlatih, pahami dulu apa yang dinilai penyelenggara beasiswa pada bagian ini.')
                            ->minHeight('8rem')
                            ->helperText('Tampil ringkas di bagian atas langkah Praktik sebagai konteks pembuka. '.self::MARKDOWN_HINT),
                    ]),

                Section::make('3. Materi modul (tampil di langkah Praktik)')
                    ->description('Video, poin penting, dan contekan teori yang mendampingi mentee langsung pada langkah Praktik. Isi minimal salah satu bagian.')
                    ->schema([
                        self::materialEditor('summary_material')
                            ->label('Ringkasan materi')
                            ->minHeight('7rem')
                            ->helperText('Ikhtisar singkat di dalam contekan materi pada langkah Praktik. '.self::MARKDOWN_HINT),
                        ListRepeater::make(
                            name: 'insights',
                            addItemLabel: 'Tambah poin penting',
                            placeholder: 'Contoh: Tujuan belajar harus spesifik dan dapat diukur.',
                            label: 'Poin penting',
                            helperText: 'Ditampilkan ringkas paling atas pada langkah Praktik agar mentee cepat menangkap intinya. Susun ulang dengan menarik barisnya.',
                            maxLength: 255,
                        ),
                        Repeater::make('coreSections')
                            ->label('Inti materi')
                            ->relationship()
                            ->orderColumn('ordering')
                            ->reorderable()
                            ->schema([
                                TextInput::make('subtitle')
                                    ->label('Subjudul')
                                    ->placeholder('Contoh: Kenali dulu apa yang dinilai')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                self::coreSectionEditor(),
                            ])
                            ->mutateRelationshipDataBeforeCreateUsing(self::markAsHtml(...))
                            ->mutateRelationshipDataBeforeSaveUsing(self::markAsHtml(...))
                            ->itemLabel(fn (array $state): string => filled($state['subtitle'] ?? null)
                                ? Str::limit((string) $state['subtitle'], 70)
                                : 'Kolom baru')
                            ->addActionLabel('Tambah kolom inti materi')
                            ->defaultItems(0)
                            ->helperText('Tampil di dalam panel contekan materi pada langkah Praktik. Satu kolom atau lebih, masing-masing dengan subjudul. Tarik barisnya untuk mengubah urutan.')
                            ->columnSpanFull(),
                        self::materialEditor('inti_material')
                            ->label('Inti materi lama (satu teks)')
                            ->minHeight('8rem')
                            ->visible(fn (?Module $record): bool => filled($record?->inti_material))
                            ->helperText('Hanya tampil ke mentee selama modul belum punya kolom inti materi di atas. Pindahkan isinya ke kolom baru, lalu kosongkan teks ini.'),
                        TextInput::make('link_video')
                            ->label('Link video YouTube (opsional)')
                            ->placeholder('https://www.youtube.com/watch?v=xxxxxxxxxxx')
                            ->url()
                            ->nullable()
                            ->maxLength(255)
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (filled($value) && Module::youtubeVideoId(is_string($value) ? $value : null) === null) {
                                    $fail('Gunakan link video YouTube, misalnya https://www.youtube.com/watch?v=xxxxxxxxxxx atau https://youtu.be/xxxxxxxxxxx.');
                                }
                            })
                            ->helperText('Tempel link YouTube apa saja (tonton, youtu.be, shorts, atau embed); sistem mengubahnya jadi pemutar langsung di atas langkah Praktik. Kosongkan bila modul tidak punya video.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('4. Pertanyaan pemancing (brainstorming)')
                    ->description('Pertanyaan ini membantu mentee menemukan ide sebelum mengisi latihan praktik. Pertanyaan dan pilihan jawaban tampil apa adanya, tanpa memanggil AI; AI hanya menyusun kerangka draf setelah mentee menjawab.')
                    ->schema([
                        Repeater::make('brainstorming_questions')
                            ->label('Pertanyaan')
                            ->schema([
                                Hidden::make('id')
                                    ->default(fn (): string => 'q_'.Str::lower((string) Str::ulid())),
                                TextInput::make('question')
                                    ->label('Teks pertanyaan')
                                    ->placeholder('Contoh: Pengalaman apa yang paling ingin kamu ceritakan?')
                                    ->required()
                                    ->maxLength(BrainstormingConfigService::MAX_QUESTION_LENGTH)
                                    ->columnSpanFull(),
                                Select::make('type')
                                    ->label('Tipe jawaban')
                                    ->options(BrainstormQuestionType::class)
                                    ->default(BrainstormQuestionType::SingleChoice->value)
                                    ->required()
                                    ->live()
                                    ->helperText('Pilihan tunggal: satu jawaban. Pilihan ganda: beberapa jawaban. Teks singkat: mentee menulis sendiri.'),
                                Toggle::make('required')
                                    ->label('Wajib dijawab')
                                    ->default(true)
                                    ->helperText('Mentee tidak bisa meminta kerangka sebelum pertanyaan wajib terjawab.'),
                                Toggle::make('active')
                                    ->label('Tampilkan ke mentee')
                                    ->default(true)
                                    ->helperText('Matikan untuk menyimpan pertanyaan sebagai draf tanpa menampilkannya.'),
                                Textarea::make('hint')
                                    ->label('Petunjuk singkat (opsional)')
                                    ->rows(2)
                                    ->maxLength(BrainstormingConfigService::MAX_HINT_LENGTH)
                                    ->helperText('Muncul di bawah pertanyaan untuk membantu mentee memahami maksudnya.')
                                    ->columnSpanFull(),
                                Repeater::make('options')
                                    ->label('Pilihan jawaban')
                                    ->schema([
                                        Hidden::make('id')
                                            ->default(fn (): string => 'o_'.Str::lower((string) Str::ulid())),
                                        TextInput::make('label')
                                            ->label('Teks pilihan')
                                            ->placeholder('Contoh: Pengalaman organisasi')
                                            ->required()
                                            ->maxLength(BrainstormingConfigService::MAX_OPTION_LENGTH),
                                        Toggle::make('active')
                                            ->label('Tampilkan pilihan ini')
                                            ->default(true),
                                    ])
                                    ->itemLabel(fn (array $state): string => filled($state['label'] ?? null)
                                        ? Str::limit((string) $state['label'], 60)
                                        : 'Pilihan baru')
                                    ->addActionLabel('Tambah pilihan jawaban')
                                    ->reorderable()
                                    ->defaultItems(2)
                                    ->maxItems(BrainstormingConfigService::MAX_OPTIONS)
                                    ->visible(self::brainstormingTypeHasOptions(...))
                                    ->required(fn (Get $get): bool => self::brainstormingTypeHasOptions($get) && (bool) $get('active'))
                                    ->helperText('Tarik barisnya untuk mengubah urutan pilihan. Hanya dipakai pada tipe pilihan.')
                                    ->columnSpanFull(),
                                Text::make(fn (Get $get): string => self::brainstormingPreview($get))
                                    ->color('gray')
                                    ->columnSpanFull(),
                            ])
                            ->itemLabel(fn (array $state): string => filled($state['question'] ?? null)
                                ? Str::limit((string) $state['question'], 70)
                                : 'Pertanyaan baru')
                            ->addActionLabel('Tambah pertanyaan pemancing')
                            ->reorderable()
                            ->defaultItems(0)
                            ->maxItems(BrainstormingConfigService::MAX_QUESTIONS)
                            ->rules([
                                fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                    foreach (app(BrainstormingConfigService::class)->validationMessages($value) as $message) {
                                        $fail($message);
                                    }
                                },
                            ])
                            ->helperText('Pertanyaan tampil berurutan. Mentee menjawab semuanya sebelum meminta AI menyusun kerangka draf.')
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),

                Callout::make('Modul baru disimpan sebagai draf')
                    ->description('Mentee belum bisa membuka modul ini. Lengkapi materi dan latihan, lihat pratinjau, lalu terbitkan dari tombol di halaman ini.')
                    ->info()
                    ->visibleOn('create'),

                Section::make('Kelengkapan modul')
                    ->description('Dihitung otomatis dari data modul ini dan dari latihan serta quick question yang terhubung. Perbaiki item merah sebelum menerbitkan.')
                    ->visibleOn('edit')
                    ->schema([
                        Text::make(fn (?Module $record): string => $record instanceof Module
                            ? 'Kelengkapan saat ini: '.app(ModuleReadinessServiceInterface::class)->progress($record).'%'
                            : '')
                            ->weight('bold'),
                        UnorderedList::make(fn (?Module $record): array => self::readinessItems($record)),
                    ])
                    ->columns(1)
                    ->collapsible(),

                Section::make('5. Saran pertanyaan AI Mentor')
                    ->description('Tampil sebagai tombol di chatbot AI Mentor pada langkah Praktik. Isi jawaban bila pertanyaannya sudah bisa dijawab tim: jawaban langsung tampil tanpa AI dan tidak mengurangi kuota mentee. Kosongkan jawaban agar pertanyaan dikirim ke AI (memakai 1 kuota).')
                    ->schema([
                        Repeater::make('mentor_suggestions')
                            ->label('Saran pertanyaan')
                            ->schema([
                                TextInput::make('question')
                                    ->label('Pertanyaan')
                                    ->placeholder('Contoh: Bagaimana cara membuka esai motivasi yang kuat?')
                                    ->required()
                                    ->maxLength(200)
                                    ->columnSpanFull(),
                                Textarea::make('answer')
                                    ->label('Jawaban tim (opsional)')
                                    ->placeholder('Tulis singkat dengan pola Poin, Alasan, Contoh, Poin. Pakai sapaan "kamu".')
                                    ->rows(4)
                                    ->maxLength(1500)
                                    ->helperText('Kosongkan bila ingin AI Mentor yang menjawab.')
                                    ->columnSpanFull(),
                            ])
                            ->itemLabel(fn (array $state): string => filled($state['question'] ?? null)
                                ? Str::limit((string) $state['question'], 70)
                                : 'Pertanyaan baru')
                            ->addActionLabel('Tambah saran pertanyaan')
                            ->reorderable()
                            ->defaultItems(0)
                            ->maxItems(Module::MAX_MENTOR_SUGGESTIONS)
                            ->helperText('Maksimal '.Module::MAX_MENTOR_SUGGESTIONS.' pertanyaan. Bila kosong, chatbot menampilkan saran umum dari judul modul dan latihan.')
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),

                Section::make('6. Data diri dari CV mentee')
                    ->description('Pilih latihan bertanda "Tampilkan di halaman CV" dari modul lain. Di langkah Praktik, mentee melihat tombol untuk menampilkan jawaban yang sudah ia isi di sana, sehingga tidak perlu mengisi ulang data dirinya.')
                    ->hidden(fn (Get $get): bool => (bool) $get('is_tryout_theory'))
                    ->schema([
                        Select::make('cvSources')
                            ->label('Sumber data diri')
                            ->relationship(
                                'cvSources',
                                'title',
                                modifyQueryUsing: fn (Builder $query, ?Module $record): Builder => self::cvSourceOptionsQuery($query, $record),
                            )
                            ->getOptionLabelFromRecordUsing(fn (PracticeForm $record): string => self::cvSourceOptionLabel($record))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->rules([
                                fn (?Module $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                    $message = self::invalidCvSourceMessage($value, $record);

                                    if ($message !== null) {
                                        $fail($message);
                                    }
                                },
                            ])
                            ->helperText(fn (Get $get): string => (self::isTemplate($get)
                                ? 'Paling berguna untuk modul Template: mentee memakai pengalamannya sebagai bahan jawaban beasiswa ini. '
                                : 'Paling berguna untuk modul Template, tapi bisa dipakai di kategori apa pun. ')
                                .'Data hanya tampil sebagai referensi: tidak ada yang terisi otomatis ke kolom jawaban, dan mentee mengubahnya di modul asal. Sumber dari modul draf atau latihan nonaktif tidak tampil ke mentee.')
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),

                Section::make('Masukan modul')
                    ->description('Mentee wajib mengisi masukan singkat di akhir modul sebelum modul berikutnya terbuka. Pertanyaan terbuka bergilir otomatis; isi kolom ini bila modul ini butuh pertanyaan khusus.')
                    ->schema([
                        TextInput::make('feedback_question')
                            ->label('Pertanyaan terbuka khusus (opsional)')
                            ->placeholder('Contoh: Bagian mana dari contoh esai yang paling membantumu?')
                            ->maxLength(200)
                            ->helperText('Kosongkan untuk memakai pertanyaan bergilir. Pakai sapaan "kamu".')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(),

                Section::make('Konteks untuk AI')
                    ->description(fn (Get $get): string => ((bool) ($get('is_ai_evaluated') ?? true))
                        ? 'Rubrik dan basis pengetahuan yang dipakai AI Mentor, Brainstorming, dan penilaian latihan. Pengaturan teknis AI — penyedia, model, dan API key — tidak diubah dari halaman ini.'
                        : 'Penilaian AI pada latihan praktik sedang dimatikan untuk modul ini; catatan di bawah hanya dipakai oleh AI Mentor dan Brainstorming bila diaktifkan.')
                    ->schema([
                        Textarea::make('ai_knowledge')
                            ->label('Rubrik dan catatan penilaian')
                            ->rows(6)
                            ->columnSpanFull()
                            ->helperText('Tuliskan kriteria penilaian atau konteks materi yang harus dipakai AI pada modul ini.'),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    /**
     * Limit the CV source options to "include in CV" forms of other modules.
     *
     * Filament also applies this to the relationship query when it syncs, so
     * the columns are qualified for the pivot join.
     *
     * @param  Builder<PracticeForm>  $query
     * @return Builder<PracticeForm>
     */
    private static function cvSourceOptionsQuery(Builder $query, ?Module $record): Builder
    {
        return $query
            ->where('practice_forms.include_in_cv', true)
            ->when($record?->exists, fn (Builder $query): Builder => $query->where('practice_forms.module_id', '!=', $record?->id))
            ->with('module:id,title');
    }

    /**
     * Label a CV source option as "Form title (Source module title)".
     */
    private static function cvSourceOptionLabel(PracticeForm $form): string
    {
        $module_title = $form->module?->title;

        return filled($module_title) ? $form->title.' ('.$module_title.')' : $form->title;
    }

    /**
     * Validate the selected CV sources on the server, not only through the options list.
     *
     * @param  mixed  $value  Selected practice form ids from the browser.
     * @param  Module|null  $record  The module being edited (null on create).
     * @return string|null The error message, or null when every id is allowed.
     */
    public static function invalidCvSourceMessage(mixed $value, ?Module $record): ?string
    {
        $ids = array_values(array_filter(
            is_array($value) ? $value : [],
            fn (mixed $id): bool => is_numeric($id),
        ));

        if ($ids === []) {
            return null;
        }

        $forms = PracticeForm::query()->whereKey($ids)->get(['id', 'module_id', 'include_in_cv']);

        if ($forms->count() !== count(array_unique(array_map(intval(...), $ids)))) {
            return 'Ada sumber data diri yang tidak ditemukan. Muat ulang halaman lalu pilih lagi.';
        }

        if ($forms->contains(fn (PracticeForm $form): bool => ! $form->include_in_cv)) {
            return 'Sumber data diri harus latihan yang bertanda "Tampilkan di halaman CV".';
        }

        if ($record?->exists && $forms->contains(fn (PracticeForm $form): bool => $form->module_id === $record->id)) {
            return 'Sumber data diri tidak boleh berasal dari modul ini sendiri.';
        }

        return null;
    }

    /**
     * Build the checklist rows from the module's real stored content.
     *
     * @return array<int, Text>
     */
    private static function readinessItems(?Module $record): array
    {
        if (! $record instanceof Module) {
            return [
                Text::make('Simpan modul terlebih dahulu untuk melihat daftar kelengkapan.'),
            ];
        }

        return array_map(
            fn (ModuleReadinessCheckData $check): Text => Text::make(
                $check->passed
                    ? $check->label
                    : $check->label.' — '.$check->hint,
            )
                ->icon(match (true) {
                    $check->passed => 'heroicon-m-check-circle',
                    $check->required => 'heroicon-m-x-circle',
                    default => 'heroicon-m-exclamation-triangle',
                })
                ->color(match (true) {
                    $check->passed => 'success',
                    $check->required => 'danger',
                    default => 'warning',
                }),
            app(ModuleReadinessServiceInterface::class)->checks($record),
        );
    }
}

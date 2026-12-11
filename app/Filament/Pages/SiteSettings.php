<?php

namespace App\Filament\Pages;

use App\Contracts\SiteSettingServiceInterface;
use App\Exceptions\SiteSettingException;
use App\Filament\Resources\SiteSettingChanges\SiteSettingChangeResource;
use App\Models\SiteSettingChange;
use App\Models\User;
use App\Support\SiteSettings\SettingDefinition;
use App\Support\SiteSettings\SettingRegistry;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Pengaturan Situs (`/admin/pengaturan-situs`, revisi 2026-12-05): every setting of SettingRegistry in one form,
 * one tab per mentee menu. Normal settings take effect on save; money settings (marked "Persetujuan ganda") become
 * proposals for Super Admin / Co-Admin. The form only collects values: SiteSettingService validates and decides.
 *
 * @property-read Schema $form
 */
class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan Situs';

    protected static ?string $navigationLabel = 'Pengaturan Situs';

    protected static ?string $title = 'Pengaturan Situs';

    protected static ?string $slug = 'pengaturan-situs';

    protected static ?int $navigationSort = 1;

    /**
     * Mentee page each tab controls, shown as a link above the fields.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const TAB_PAGES = [
        'umum' => ['dashboard', 'Kalimat loading muncul di semua halaman mentee.'],
        'daftar' => ['dashboard', 'Mengatur menu Daftar: Kenali diri, Jalur, dan bantuan AI menulis.'],
        'beasiswa' => ['scholarships.index', 'Mengatur menu Beasiswa: cek kecocokan, Pilihanku, dan riset AI.'],
        'latihan' => ['practice.index', 'Mengatur menu Latihan: Try Out, Tes IQ, dan mentor AI.'],
        'game' => ['game.index', 'Mengatur menu Game dan Skular Arena.'],
        'misi' => ['dashboard', 'Mengatur badge Diamond + EXP di header: misi harian dan EXP aksi kecil.'],
        'toko' => ['premium', 'Mengatur Toko: harga paket, paket Diamond, Tukar Diamond, voucher, dan Lucky Draw.'],
    ];

    /**
     * Form state, keyed by SettingDefinition::field().
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Settings changed by someone else since this admin's previous visit (red dot, revisi 2026-12-11).
     *
     * @var list<string>
     */
    #[Locked]
    public array $unseen_keys = [];

    /**
     * Setting key opened from Cari cepat; its field gets an outline (revisi 2026-12-11).
     */
    #[Url]
    public ?string $cari = null;

    /**
     * Only admins with the "View:SiteSetting" permission (Admin Product, Co-Admin, Super Admin).
     */
    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('View:SiteSetting');
    }

    /**
     * Page subheading.
     */
    public function getSubheading(): string|Htmlable|null
    {
        $required = app(SiteSettingServiceInterface::class)->approvalsRequired();

        return "Ubah isi dan aturan situs tanpa coding. Pengaturan biasa langsung berlaku. Pengaturan bertanda \"Persetujuan ganda\" (harga, Diamond, voucher, batas paket, kuota AI) baru berlaku setelah disetujui {$required} orang (Super Admin/Co-Admin, bukan pengusul).";
    }

    /**
     * Fill the form with the live values.
     */
    public function mount(): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $service = app(SiteSettingServiceInterface::class);
            $this->unseen_keys = $service->unseenKeys($user);
            $service->markSeen($user);
        }

        $this->fillFromCurrent();
    }

    /**
     * Menu badge: settings changed by someone else since this admin last opened the page.
     */
    public static function getNavigationBadge(): ?string
    {
        $user = Auth::user();

        if (! $user instanceof User || ! static::canAccess()) {
            return null;
        }

        $count = count(app(SiteSettingServiceInterface::class)->unseenKeys($user));

        return $count > 0 ? (string) $count : null;
    }

    /**
     * Unseen changes are a notification, so the badge is red.
     */
    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    /**
     * Tooltip of the menu badge.
     */
    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pengaturan yang baru diubah admin lain sejak kunjunganmu terakhir';
    }

    /**
     * Small round dot shown next to a changed setting, section, or search result.
     *
     * @param  bool  $unseen  Red when the admin has not seen the change yet, amber when it is only recent.
     */
    public static function dot(bool $unseen): string
    {
        $color = $unseen ? '#ef4444' : '#f59e0b';
        $title = $unseen ? 'Baru diubah, belum kamu lihat' : 'Diubah beberapa hari terakhir';

        return '<span data-test="setting-dot" title="'.$title.'" style="display:inline-block;width:.5rem;height:.5rem;border-radius:9999px;background:'.$color.';margin-left:.4rem;vertical-align:middle"></span>';
    }

    /**
     * The settings form: one tab per mentee menu, one section per topic.
     *
     * @param  Schema  $schema  The form schema.
     * @return Schema The configured schema.
     */
    public function form(Schema $schema): Schema
    {
        $service = app(SiteSettingServiceInterface::class);
        $pending = SiteSettingChange::query()->where('status', SiteSettingChange::STATUS_PENDING)->pluck('key')->flip()->all();
        $recent = $service->recentChanges();
        $unseen = array_flip($this->unseen_keys);
        $tabs = [];

        foreach (SettingRegistry::GROUPS as $group => $title) {
            $sections = [];
            $changed_sections = [];
            $changed_in_tab = 0;

            foreach ($service->definitions() as $definition) {
                if ($definition->group !== $group) {
                    continue;
                }

                $change = $recent[$definition->key] ?? null;
                $sections[$definition->section][] = $this->field($definition, array_key_exists($definition->key, $pending), $change, isset($unseen[$definition->key]));

                if ($change !== null) {
                    $changed_in_tab++;
                    $changed_sections[$definition->section] = ($changed_sections[$definition->section] ?? false) || isset($unseen[$definition->key]);
                }
            }

            if ($sections === []) {
                continue;
            }

            [$route, $about] = self::TAB_PAGES[$group];
            $components = [
                Callout::make($about)
                    ->info()
                    ->description('Lihat hasilnya di halaman mentee setelah menyimpan.')
                    ->actions([
                        Action::make("open_{$group}")
                            ->label('Buka halaman mentee')
                            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->url(fn (): string => route($route))
                            ->openUrlInNewTab(),
                    ]),
            ];

            foreach ($sections as $section => $fields) {
                $heading = array_key_exists($section, $changed_sections) ? new HtmlString(e($section).self::dot($changed_sections[$section])) : $section;
                $components[] = Section::make($heading)->schema($fields)->columns(2)->collapsible();
            }

            $tab = Tab::make($title)->id($group)->schema($components);

            if ($changed_in_tab > 0) {
                $tab->badge($changed_in_tab)->badgeColor('danger')->badgeTooltip('Pengaturan yang baru diubah');
            }

            $tabs[] = $tab;
        }

        return $schema
            ->components([
                Tabs::make('groups')->tabs($tabs)->persistTabInQueryString(),
                Section::make('Alasan perubahan uang')
                    ->description('Wajib diisi bila kamu mengubah pengaturan bertanda "Persetujuan ganda". Penyetuju membaca alasan ini.')
                    ->schema([
                        Textarea::make('reason')
                            ->hiddenLabel()
                            ->rows(2)
                            ->maxLength(500)
                            ->placeholder('Contoh: harga coaching disesuaikan dengan fee coach baru Rp150.000/sesi.'),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * Page content: the form with its save button.
     *
     * @param  Schema  $schema  The page schema.
     * @return Schema The configured schema.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Simpan pengaturan')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                        Action::make('history')
                            ->label('Persetujuan dan riwayat')
                            ->color('gray')
                            ->url(fn (): string => SiteSettingChangeResource::getUrl('index'))
                            ->visible(fn (): bool => SiteSettingChangeResource::canViewAny()),
                    ])->sticky(),
                ]),
        ]);
    }

    /**
     * Send the changed values to the service: normal ones apply, money ones become proposals.
     */
    public function save(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $state = $this->form->getState();
        $values = [];

        foreach (app(SiteSettingServiceInterface::class)->definitions() as $definition) {
            if (array_key_exists($definition->field(), $state)) {
                $values[$definition->key] = $state[$definition->field()];
            }
        }

        try {
            $result = app(SiteSettingServiceInterface::class)->save($user, $values, is_string($state['reason'] ?? null) ? $state['reason'] : null);
        } catch (SiteSettingException $exception) {
            Notification::make()->title('Belum tersimpan')->body($exception->getMessage())->danger()->persistent()->send();

            return;
        }

        if ($result['applied'] === 0 && $result['proposed'] === 0) {
            Notification::make()->title('Tidak ada yang berubah')->info()->send();

            return;
        }

        $lines = [];

        if ($result['applied'] > 0) {
            $lines[] = "{$result['applied']} pengaturan langsung berlaku.";
        }

        if ($result['proposed'] > 0) {
            $lines[] = "{$result['proposed']} perubahan uang menunggu persetujuan ganda.";
        }

        Notification::make()->title('Tersimpan')->body(implode(' ', $lines))->success()->send();
        $this->fillFromCurrent();
    }

    /**
     * Build the form field of one setting.
     *
     * @param  array{at: CarbonImmutable, by: string|null, pending: bool}|null  $change  Its recent change, if any.
     * @param  bool  $is_unseen  Whether the change is new for this admin.
     */
    private function field(SettingDefinition $definition, bool $is_pending, ?array $change = null, bool $is_unseen = false): Field
    {
        $service = app(SiteSettingServiceInterface::class);
        $name = $definition->field();

        $field = match ($definition->type) {
            SettingDefinition::TYPE_BOOLEAN => Toggle::make($name)->inline(false),
            SettingDefinition::TYPE_INTEGER => TextInput::make($name)->integer()->minValue($definition->min)->maxValue($definition->max)->required(! $definition->nullable),
            SettingDefinition::TYPE_DECIMAL => TextInput::make($name)->numeric()->step(0.01)->minValue($definition->min)->maxValue($definition->max)->required(! $definition->nullable),
            SettingDefinition::TYPE_TEXTAREA => Textarea::make($name)->rows(3)->maxLength($definition->max_length)->required()->columnSpanFull(),
            SettingDefinition::TYPE_LIST => Textarea::make($name)->rows(4)->autosize()->required()->columnSpanFull(),
            SettingDefinition::TYPE_WEIGHTS => Repeater::make($name)
                ->schema([
                    TextInput::make('percent')->label('Diskon (%)')->integer()->minValue($definition->min)->maxValue($definition->max)->required(),
                    TextInput::make('weight')->label('Bobot')->integer()->minValue(0)->maxValue(1000)->required(),
                ])
                ->columns(2)
                ->addActionLabel('Tambah baris')
                ->reorderable(false)
                ->columnSpanFull(),
            SettingDefinition::TYPE_DATETIME => DateTimePicker::make($name)->seconds(false)->native(false),
            SettingDefinition::TYPE_SELECT => Select::make($name)->options($definition->options)->native(false)->required(),
            default => TextInput::make($name)->maxLength($definition->max_length)->required(),
        };

        $help = array_filter([
            $definition->help,
            $definition->type === SettingDefinition::TYPE_LIST ? 'Satu baris = satu kalimat.' : null,
            $service->isOverridden($definition->key) ? 'Bawaan kode: '.$service->display($service->default($definition->key)).'.' : null,
            $definition->cost !== null ? "Cek biaya: {$definition->cost}" : null,
            $change !== null && ! $change['pending'] ? 'Diubah '.$change['at']->timezone('Asia/Jakarta')->translatedFormat('j M H:i').($change['by'] !== null ? " oleh {$change['by']}" : '').'.' : null,
        ]);

        $label = $change !== null ? new HtmlString(e($definition->label).self::dot($is_unseen)) : $definition->label;
        $field->label($label)->helperText($help === [] ? null : implode(' ', $help))
            ->extraFieldWrapperAttributes([
                'id' => 'setting-'.$name,
                'style' => $this->cari === $definition->key ? 'outline:2px solid #f2994a;outline-offset:6px;border-radius:.5rem;scroll-margin-top:6rem' : 'scroll-margin-top:6rem',
            ]);

        if ($is_pending) {
            return $field->disabled()->hint('Menunggu persetujuan')->hintColor('warning')->hintIcon(Heroicon::OutlinedClock);
        }

        if ($definition->money) {
            $field->hint('Persetujuan ganda')->hintColor('danger')->hintIcon(Heroicon::OutlinedShieldCheck);
        }

        return $field;
    }

    /**
     * Put the live values into the form, shaped for each field type.
     */
    private function fillFromCurrent(): void
    {
        $service = app(SiteSettingServiceInterface::class);
        $state = ['reason' => null];

        foreach ($service->definitions() as $definition) {
            $value = $service->current($definition->key);

            $state[$definition->field()] = match ($definition->type) {
                SettingDefinition::TYPE_LIST => implode("\n", array_map(fn (mixed $line): string => is_scalar($line) ? (string) $line : '', (array) $value)),
                SettingDefinition::TYPE_WEIGHTS => array_map(
                    fn (int|string $percent, mixed $weight): array => ['percent' => (int) $percent, 'weight' => is_numeric($weight) ? (int) $weight : 0],
                    array_keys((array) $value),
                    array_values((array) $value),
                ),
                SettingDefinition::TYPE_BOOLEAN => (bool) $value,
                default => $value,
            };
        }

        $this->form->fill($state);
    }
}

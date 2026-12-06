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
        $this->fillFromCurrent();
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
        $tabs = [];

        foreach (SettingRegistry::GROUPS as $group => $title) {
            $sections = [];

            foreach ($service->definitions() as $definition) {
                if ($definition->group !== $group) {
                    continue;
                }

                $sections[$definition->section][] = $this->field($definition, array_key_exists($definition->key, $pending));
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
                $components[] = Section::make($section)->schema($fields)->columns(2)->collapsible();
            }

            $tabs[] = Tab::make($title)->id($group)->schema($components);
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
     */
    private function field(SettingDefinition $definition, bool $is_pending): Field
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
            $service->isOverridden($definition->key) ? 'Bawaan kode: '.$service->display($service->default($definition->key)) : null,
            $definition->cost !== null ? "Cek biaya: {$definition->cost}" : null,
        ]);

        $field->label($definition->label)->helperText($help === [] ? null : implode(' ', $help));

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

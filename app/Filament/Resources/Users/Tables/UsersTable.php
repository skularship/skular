<?php

namespace App\Filament\Resources\Users\Tables;

use App\Contracts\AdminGrantServiceInterface;
use App\Enums\EventRegistrationStatus;
use App\Filament\Actions\ResendVerificationEmailAction;
use App\Filament\Resources\Users\Pages\TrackUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\AdminNewFeature;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * List table of the Pengguna resource (columns, filters and actions). Super Admin and Co-Admin can set Pro by hand
 * and send Diamond to one mentee or to every selected mentee at once (revisi 2026-12-06, AdminGrantServiceInterface).
 */
class UsersTable
{
    /**
     * Add columns, filters and actions to the table.
     *
     * @param  Table  $table  The table to configure.
     * @return Table The configured table.
     */
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('proSubscription.active_until')
                    ->label('Pro sampai')
                    ->date('d M Y')
                    ->badge()
                    ->color(fn (User $record): string => $record->hasPro() ? 'success' : 'gray')
                    ->placeholder('Gratis')
                    ->sortable(),
                TextColumn::make('coin_balance')
                    ->label('Diamond')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('email_verified_at')
                    ->dateTime()
                    ->sortable()
                    ->hiddenFrom('md'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('two_factor_confirmed_at')
                    ->dateTime()
                    ->sortable()
                    ->hiddenFrom('xl'),
                TextColumn::make('google_id')
                    ->searchable()
                    ->hiddenFrom('xl'),
                TextColumn::make('avatar_url')
                    ->searchable()
                    ->hiddenFrom('xl'),
                TextColumn::make('level')
                    ->badge()
                    ->searchable(),
                TextColumn::make('age')
                    ->numeric()
                    ->sortable()
                    ->hiddenFrom('md'),
                TextColumn::make('gpa')
                    ->numeric()
                    ->sortable()
                    ->hiddenFrom('md'),
                IconColumn::make('has_sktm')
                    ->boolean()
                    ->hiddenFrom('lg'),
                TextColumn::make('desired_level')
                    ->badge()
                    ->searchable()
                    ->hiddenFrom('md'),
                TextColumn::make('desired_location')
                    ->badge()
                    ->searchable()
                    ->hiddenFrom('md'),
                TextColumn::make('cluster.name')
                    ->searchable()
                    ->hiddenFrom('lg'),
                TextColumn::make('phone')
                    ->searchable()
                    ->hiddenFrom('lg'),
                TextColumn::make('subscription')
                    ->searchable()
                    ->hiddenFrom('xl'),
                TextColumn::make('profile_completed_at')
                    ->dateTime()
                    ->sortable()
                    ->hiddenFrom('lg'),
            ])
            ->stackedOnMobile()
            ->filters([
                TernaryFilter::make('pro')
                    ->label('Paket')
                    ->placeholder('Semua')
                    ->trueLabel('Pro aktif')
                    ->falseLabel('Gratis')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('proSubscription', fn (Builder $inner) => $inner->where('active_until', '>', now())),
                        false: fn (Builder $query) => $query->whereDoesntHave('proSubscription', fn (Builder $inner) => $inner->where('active_until', '>', now())),
                    ),
                TernaryFilter::make('email_verified_at')
                    ->label('Email terverifikasi')
                    ->nullable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    self::setProAction(),
                    self::sendDiamondAction(),
                ])->label('Pro & Diamond')->icon(Heroicon::OutlinedGift)->button()->visible(fn (): bool => self::canGrant()),
                ResendVerificationEmailAction::make(),
                // Permintaan Farhan 2026-12-10: one mentee seen whole (profile, scholarships, behaviour, money).
                Action::make('track')->label('Jejak')->icon(Heroicon::OutlinedFingerPrint)->color('gray')
                    ->visible(fn (): bool => TrackUser::canTrack())
                    ->url(fn (User $record): string => UserResource::getUrl('track', ['record' => $record])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::bulkSendDiamondAction(),
                    self::bulkGrantProAction(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada pengguna')
            ->emptyStateDescription('Tambahkan pengguna pertama, atau tunggu mentee mendaftar melalui halaman registrasi.')
            ->emptyStateIcon('heroicon-o-users')
            ->emptyStateActions([
                CreateAction::make()->label('Tambah pengguna'),
            ]);
    }

    /**
     * Whether the signed-in admin may grant Pro or Diamond.
     */
    private static function canGrant(): bool
    {
        $admin = Auth::user();

        return $admin instanceof User && app(AdminGrantServiceInterface::class)->canGrant($admin);
    }

    /**
     * The signed-in admin, or a 403.
     */
    private static function admin(): User
    {
        $admin = Auth::user();
        abort_unless($admin instanceof User && app(AdminGrantServiceInterface::class)->canGrant($admin), 403);

        return $admin;
    }

    /**
     * Shared reason field (required, kept in admin_grants).
     */
    private static function reasonField(): TextInput
    {
        return TextInput::make('reason')
            ->label('Alasan')
            ->placeholder('Mis. hadiah lomba esai, kompensasi error pembayaran')
            ->required()
            ->minLength(5)
            ->maxLength(300);
    }

    /**
     * Pro Terbatas switch: free Pro without the Pro Diamond price (keputusan Farhan 2026-12-06).
     */
    private static function limitedField(): Toggle
    {
        return Toggle::make('limited')
            ->label('Pro Terbatas (gratis, tanpa harga Diamond Pro)')
            ->helperText('Semua fitur Pro terbuka, tapi beli pakai Diamond tetap harga non-Pro.')
            ->default(false);
    }

    /**
     * Turn Pro on / extend it, or switch it off, for one mentee.
     */
    private static function setProAction(): Action
    {
        return Action::make('setPro')
            ->label('Atur Pro')
            ->icon(Heroicon::OutlinedSparkles)
            ->modalHeading(fn (User $record): string => 'Atur Pro: '.$record->email)
            ->modalDescription(fn (User $record): string => $record->hasPro()
                ? 'Sekarang Pro sampai '.$record->proSubscription?->active_until->translatedFormat('d M Y H:i').'. Menambah hari menyambung dari tanggal itu.'
                : 'Sekarang Gratis. Pro mulai hari ini.')
            ->schema([
                Radio::make('mode')
                    ->label('Aksi')
                    ->options(['grant' => 'Beri / perpanjang Pro', 'revoke' => 'Cabut Pro sekarang'])
                    ->default('grant')
                    ->live()
                    ->required(),
                TextInput::make('days')
                    ->label('Tambah berapa hari')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(3650)
                    ->default(30)
                    ->required(fn (Get $get): bool => $get('mode') === 'grant')
                    ->visible(fn (Get $get): bool => $get('mode') === 'grant'),
                self::limitedField()->visible(fn (Get $get): bool => $get('mode') === 'grant'),
                self::reasonField(),
            ])
            ->action(function (User $record, array $data): void {
                $grants = app(AdminGrantServiceInterface::class);

                try {
                    if (($data['mode'] ?? 'grant') === 'revoke') {
                        $done = $grants->revokePro(self::admin(), $record, (string) $data['reason']);
                        Notification::make()->title($done ? 'Pro dicabut.' : 'Mentee ini memang sedang tidak Pro.')->success()->send();

                        return;
                    }

                    $subscription = $grants->grantPro(self::admin(), $record, (int) $data['days'], (string) $data['reason'], null, (bool) ($data['limited'] ?? false));
                    Notification::make()->title('Pro aktif sampai '.$subscription->active_until->translatedFormat('d M Y H:i').'.')->success()->send();
                } catch (ValidationException $exception) {
                    Notification::make()->title((string) collect($exception->errors())->flatten()->first())->warning()->send();
                }
            });
    }

    /**
     * Send Diamond to one mentee.
     */
    private static function sendDiamondAction(): Action
    {
        return Action::make('sendDiamond')
            ->label('Kirim Diamond')
            ->icon(Heroicon::OutlinedGift)
            ->modalHeading(fn (User $record): string => 'Kirim Diamond ke '.$record->email)
            ->modalDescription(fn (User $record): string => 'Saldo sekarang '.number_format($record->coin_balance, 0, ',', '.').' Diamond.')
            ->schema([
                TextInput::make('amount')->label('Jumlah Diamond')->integer()->minValue(1)->maxValue((int) config('coins.admin_gift.max_per_user', 10000))->required(),
                self::reasonField(),
            ])
            ->action(function (User $record, array $data): void {
                try {
                    app(AdminGrantServiceInterface::class)->sendDiamond(self::admin(), [$record], (int) $data['amount'], (string) $data['reason']);
                    Notification::make()->title(number_format((int) $data['amount'], 0, ',', '.').' Diamond terkirim.')->success()->send();
                } catch (ValidationException $exception) {
                    Notification::make()->title((string) collect($exception->errors())->flatten()->first())->warning()->send();
                }
            });
    }

    /**
     * Send the same Diamond amount to every selected mentee.
     */
    private static function bulkSendDiamondAction(): BulkAction
    {
        return BulkAction::make('bulkSendDiamond')
            ->label('Kirim Diamond ke yang dipilih')
            ->icon(Heroicon::OutlinedGift)
            ->visible(fn (): bool => self::canGrant())
            ->modalHeading('Kirim Diamond massal')
            ->modalDescription(fn (Collection $records): string => 'Tiap mentee yang dipilih ('.$records->count().' orang) mendapat jumlah yang sama, sekali per kiriman. Pilih "Select all" di tabel untuk mengirim ke semua hasil filter.')
            ->schema([
                TextInput::make('amount')->label('Diamond per mentee')->integer()->minValue(1)->maxValue((int) config('coins.admin_gift.max_per_user', 10000))->required(),
                self::reasonField(),
            ])
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, array $data): void {
                /** @var Collection<int, User> $records */
                try {
                    $sent = app(AdminGrantServiceInterface::class)->sendDiamond(self::admin(), $records, (int) $data['amount'], (string) $data['reason']);
                    Notification::make()->title(number_format((int) $data['amount'], 0, ',', '.')." Diamond terkirim ke {$sent} mentee.")->success()->send();
                } catch (ValidationException $exception) {
                    Notification::make()->title((string) collect($exception->errors())->flatten()->first())->warning()->send();
                }
            });
    }

    /**
     * Header action "Hadiah massal" (keputusan Farhan 2026-12-09, dulu hanya Kirim Diamond ke banyak akun): the same
     * Diamond and/or Pro days to many accounts at once, picked by pasted emails or by the registrants of one event
     * (e.g. a gift for joining a webinar). Emails without an account can be queued (pending_grants) and receive the
     * gift once they sign up. Unknown emails are named in the notice, so a gift round never fails on one typo.
     */
    public static function sendDiamondByEmailAction(): Action
    {
        return Action::make('sendDiamondByEmail')
            ->label('Hadiah massal (Pro / Diamond)')
            ->icon(Heroicon::OutlinedGift)
            ->badge(AdminNewFeature::badge('gift_blast'))
            ->badgeColor('danger')
            ->visible(fn (): bool => self::canGrant())
            ->modalHeading('Hadiah massal')
            ->modalDescription('Kirim Diamond, Pro, atau keduanya ke banyak akun sekaligus. Sekali per kiriman.')
            ->schema([
                Radio::make('source')
                    ->label('Penerima')
                    ->options(['emails' => 'Tempel daftar email', 'event' => 'Pendaftar sebuah event'])
                    ->default('emails')
                    ->inline()
                    ->live(),
                Textarea::make('emails')
                    ->label('Email penerima')
                    ->placeholder("andi@gmail.com\nsiti@gmail.com")
                    ->helperText('Pisahkan dengan baris baru, koma, atau spasi.')
                    ->rows(6)
                    ->visible(fn (Get $get): bool => $get('source') !== 'event')
                    ->required(fn (Get $get): bool => $get('source') !== 'event'),
                Select::make('event_id')
                    ->label('Event')
                    ->options(fn (): array => Event::query()->latest('starts_at')->limit(50)->get()
                        ->mapWithKeys(fn (Event $event): array => [$event->id => $event->title.' ('.$event->starts_at->timezone('Asia/Jakarta')->format('d M Y').')'])->all())
                    ->searchable()
                    ->visible(fn (Get $get): bool => $get('source') === 'event')
                    ->required(fn (Get $get): bool => $get('source') === 'event'),
                Toggle::make('attended_only')
                    ->label('Hanya yang ditandai hadir')
                    ->visible(fn (Get $get): bool => $get('source') === 'event'),
                TextInput::make('amount')->label('Diamond per akun')->integer()->minValue(0)->maxValue((int) config('coins.admin_gift.max_per_user', 10000))->default(0),
                TextInput::make('pro_days')->label('Hari Pro per akun')->helperText('0 = tanpa Pro. Menyambung dari tanggal Pro berakhir.')->integer()->minValue(0)->maxValue(3650)->default(0),
                self::limitedField(),
                Toggle::make('queue_missing')
                    ->label('Simpan untuk email yang belum punya akun (masuk otomatis saat mereka daftar)')
                    ->default(true)
                    ->visible(fn (Get $get): bool => $get('source') !== 'event'),
                self::reasonField(),
            ])
            ->action(function (array $data): void {
                $missing = [];

                if (($data['source'] ?? 'emails') === 'event') {
                    $users = User::query()->whereIn('id', EventRegistration::query()
                        ->where('event_id', (int) $data['event_id'])
                        ->whereIn('status', ($data['attended_only'] ?? false)
                            ? [EventRegistrationStatus::Attended]
                            : [EventRegistrationStatus::Registered, EventRegistrationStatus::Attended])
                        ->select('user_id'))->get();
                } else {
                    ['found' => $users, 'missing' => $missing] = self::usersFromEmails((string) $data['emails']);
                }

                if ($users->isEmpty() && ($missing === [] || ! ($data['queue_missing'] ?? true))) {
                    Notification::make()->title('Tidak ada akun yang cocok.')->warning()->send();

                    return;
                }

                try {
                    $result = app(AdminGrantServiceInterface::class)->blast(
                        self::admin(),
                        $users,
                        $missing,
                        (int) ($data['amount'] ?? 0),
                        (int) ($data['pro_days'] ?? 0),
                        (bool) ($data['limited'] ?? false),
                        (string) $data['reason'],
                        (bool) ($data['queue_missing'] ?? true),
                    );
                    $parts = array_filter([
                        $result['diamond'] > 0 ? number_format((int) $data['amount'], 0, ',', '.')." Diamond terkirim ke {$result['diamond']} akun" : null,
                        $result['pro'] > 0 ? "Pro {$data['pro_days']} hari ke {$result['pro']} akun" : null,
                        $result['queued'] > 0 ? "{$result['queued']} email disimpan sampai mendaftar" : null,
                    ]);
                    $notice = Notification::make()->title(implode('. ', $parts).'.')->success();
                    if ($missing !== [] && ! ($data['queue_missing'] ?? true)) {
                        $notice->body('Tidak ditemukan: '.implode(', ', $missing))->persistent();
                    }
                    $notice->send();
                } catch (ValidationException $exception) {
                    Notification::make()->title((string) collect($exception->errors())->flatten()->first())->warning()->send();
                }
            });
    }

    /**
     * Split pasted text into unique emails and look up their accounts (case-insensitive).
     *
     * @return array{found: Collection<int, User>, missing: list<string>}
     */
    public static function usersFromEmails(string $text): array
    {
        // Revisi 2026-12-10 (Farhan: tempel langsung dari Google Form): only real addresses are picked out, so a pasted
        // column header, name or timestamp never turns into a "missing email" or a pending gift.
        preg_match_all('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/', mb_strtolower($text), $matches);

        $emails = collect($matches[0])
            ->map(fn (string $email): string => rtrim($email, '.'))
            ->unique()
            ->values();

        $found = User::query()->whereIn(DB::raw('LOWER(email)'), $emails->all())->get();
        $known = $found->map(fn (User $user): string => mb_strtolower($user->email))->all();

        return [
            'found' => $found,
            'missing' => array_values($emails->reject(fn (string $email): bool => in_array($email, $known, true))->all()),
        ];
    }

    /**
     * Give or extend Pro for every selected mentee.
     */
    private static function bulkGrantProAction(): BulkAction
    {
        return BulkAction::make('bulkGrantPro')
            ->label('Beri Pro ke yang dipilih')
            ->icon(Heroicon::OutlinedSparkles)
            ->visible(fn (): bool => self::canGrant())
            ->modalHeading('Beri Pro massal')
            ->modalDescription(fn (Collection $records): string => 'Tiap mentee yang dipilih ('.$records->count().' orang) mendapat tambahan hari Pro; yang masih Pro menyambung dari tanggal berakhirnya.')
            ->schema([
                TextInput::make('days')->label('Tambah berapa hari')->integer()->minValue(1)->maxValue(3650)->default(30)->required(),
                self::limitedField(),
                self::reasonField(),
            ])
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, array $data): void {
                /** @var Collection<int, User> $records */
                $grants = app(AdminGrantServiceInterface::class);
                $admin = self::admin();
                $batch = (string) str()->uuid();

                try {
                    foreach ($records as $record) {
                        $grants->grantPro($admin, $record, (int) $data['days'], (string) $data['reason'], $batch, (bool) ($data['limited'] ?? false));
                    }

                    Notification::make()->title("Pro +{$data['days']} hari untuk {$records->count()} mentee.")->success()->send();
                } catch (ValidationException $exception) {
                    Notification::make()->title((string) collect($exception->errors())->flatten()->first())->warning()->send();
                }
            });
    }
}

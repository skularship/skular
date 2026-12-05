<?php

namespace App\Filament\Resources\SiteSettingChanges\Tables;

use App\Contracts\SiteSettingServiceInterface;
use App\Exceptions\SiteSettingException;
use App\Models\SiteSettingApproval;
use App\Models\SiteSettingChange;
use App\Models\User;
use App\Support\SiteSettings\SettingRegistry;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Table of Pengaturan Situs changes with the double-approval actions. Every decision goes through
 * SiteSettingServiceInterface, which re-checks the rules on the server.
 */
class SiteSettingChangesTable
{
    /**
     * Add columns, filters and actions to the table.
     *
     * @param  Table  $table  The table to configure.
     * @return Table The configured table.
     */
    public static function configure(Table $table): Table
    {
        $service = app(SiteSettingServiceInterface::class);

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['proposer', 'decider', 'approvals.user'])
                ->orderByRaw("case when status = 'pending' then 0 else 1 end"))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime()->sortable(),
                TextColumn::make('label')->label('Pengaturan')
                    ->description(fn (SiteSettingChange $record): string => SettingRegistry::GROUPS[$record->group] ?? $record->group)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('old_value')->label('Sebelum')
                    ->state(fn (SiteSettingChange $record): string => $service->display($record->old_value))
                    ->limit(60)->wrap(),
                TextColumn::make('new_value')->label('Sesudah')
                    ->state(fn (SiteSettingChange $record): string => $service->display($record->new_value))
                    ->limit(60)->wrap()->weight('bold'),
                IconColumn::make('is_money')->label('Uang')->boolean()
                    ->trueIcon(Heroicon::OutlinedBanknotes)->falseIcon(Heroicon::OutlinedMinus)
                    ->trueColor('danger')->falseColor('gray'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (SiteSettingChange $record): string => $record->status === SiteSettingChange::STATUS_PENDING
                        ? 'Menunggu ('.$record->approvals->count().'/'.$service->approvalsRequired($record).')'
                        : $record->statusLabel())
                    ->color(fn (string $state): string => match ($state) {
                        SiteSettingChange::STATUS_APPLIED => 'success',
                        SiteSettingChange::STATUS_PENDING => 'warning',
                        SiteSettingChange::STATUS_REJECTED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('proposer.name')->label('Oleh')->placeholder('-')
                    ->description(fn (SiteSettingChange $record): ?string => $record->reason),
                TextColumn::make('approvals')->label('Disetujui')
                    ->state(fn (SiteSettingChange $record): string => $record->approvals->map(fn (SiteSettingApproval $approval): string => $approval->user->name)->implode(', '))
                    ->placeholder('-')
                    ->description(fn (SiteSettingChange $record): ?string => $record->decision_note),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(SiteSettingChange::STATUS_LABELS),
                SelectFilter::make('group')->label('Menu')->options(SettingRegistry::GROUPS),
                TernaryFilter::make('is_money')->label('Perubahan uang'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (SiteSettingChange $record): bool => self::user() instanceof User && $service->canApprove(self::user(), $record))
                    ->requiresConfirmation()
                    ->modalHeading('Setujui perubahan uang?')
                    ->modalDescription(fn (SiteSettingChange $record): string => "{$record->label}: {$service->display($record->old_value)} menjadi {$service->display($record->new_value)}. Alasan: ".($record->reason ?? '-').'. Pastikan biaya nyatanya sudah dicek.')
                    ->action(function (SiteSettingChange $record) use ($service): void {
                        self::run(function () use ($record, $service): string {
                            $result = $service->approve(self::user() ?? abort(403), $record);

                            return match ($result->status) {
                                SiteSettingChange::STATUS_APPLIED => 'Disetujui dan langsung berlaku.',
                                SiteSettingChange::STATUS_STALE => 'Nilainya sudah berubah sejak diusulkan, jadi usulan ini kedaluwarsa. Minta pengusul mengusulkan ulang.',
                                default => 'Persetujuanmu tercatat. Menunggu penyetuju berikutnya.',
                            };
                        });
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (SiteSettingChange $record): bool => self::user() instanceof User && $service->canApprove(self::user(), $record))
                    ->schema([
                        Textarea::make('note')->label('Alasan penolakan')->required()->maxLength(500),
                    ])
                    ->action(function (SiteSettingChange $record, array $data) use ($service): void {
                        self::run(function () use ($record, $data, $service): string {
                            $service->reject(self::user() ?? abort(403), $record, (string) ($data['note'] ?? ''));

                            return 'Usulan ditolak.';
                        });
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('gray')
                    ->visible(fn (SiteSettingChange $record): bool => $record->status === SiteSettingChange::STATUS_PENDING && $record->proposed_by === self::user()?->id)
                    ->requiresConfirmation()
                    ->action(function (SiteSettingChange $record) use ($service): void {
                        self::run(function () use ($record, $service): string {
                            $service->cancel(self::user() ?? abort(403), $record);

                            return 'Usulan dibatalkan.';
                        });
                    }),
                Action::make('revert')
                    ->label('Kembalikan')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(fn (SiteSettingChange $record): bool => $record->status === SiteSettingChange::STATUS_APPLIED && (bool) self::user()?->can('Update:SiteSetting'))
                    ->modalHeading('Kembalikan ke nilai sebelumnya?')
                    ->modalDescription(fn (SiteSettingChange $record): string => $record->is_money
                        ? 'Ini perubahan uang, jadi pengembalian juga menunggu persetujuan ganda.'
                        : 'Nilai sebelumnya langsung berlaku lagi.')
                    ->schema([
                        Textarea::make('reason')->label('Alasan')->maxLength(500)
                            ->required(fn (SiteSettingChange $record): bool => $record->is_money),
                    ])
                    ->action(function (SiteSettingChange $record, array $data) use ($service): void {
                        self::run(function () use ($record, $data, $service): string {
                            $new = $service->revert(self::user() ?? abort(403), $record, is_string($data['reason'] ?? null) ? $data['reason'] : null);

                            return $new->status === SiteSettingChange::STATUS_PENDING ? 'Pengembalian menunggu persetujuan ganda.' : 'Nilai sebelumnya berlaku lagi.';
                        });
                    }),
            ])
            ->emptyStateHeading('Belum ada perubahan')
            ->emptyStateDescription('Perubahan dari Pengaturan Situs tercatat di sini, termasuk usulan uang yang menunggu persetujuan.')
            ->emptyStateIcon('heroicon-o-shield-check');
    }

    /**
     * The signed-in admin.
     */
    private static function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    /**
     * Run a decision and show its result or the refusal as a notification.
     *
     * @param  callable(): string  $decision
     */
    private static function run(callable $decision): void
    {
        try {
            Notification::make()->title($decision())->success()->send();
        } catch (SiteSettingException $exception) {
            Notification::make()->title('Tidak bisa diproses')->body($exception->getMessage())->danger()->send();
        }
    }
}

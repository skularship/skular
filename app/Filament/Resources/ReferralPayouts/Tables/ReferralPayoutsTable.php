<?php

namespace App\Filament\Resources\ReferralPayouts\Tables;

use App\Contracts\ReferralServiceInterface;
use App\Models\ReferralPayout;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Payout requests, newest first, with "Sudah ditransfer" and "Tolak" for pending rows (Update permission).
 */
class ReferralPayoutsTable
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
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime()->sortable(),
                TextColumn::make('user.name')->label('Mentee')->description(fn (ReferralPayout $record): string => (string) $record->user->email)->searchable(),
                TextColumn::make('amount')->label('Jumlah')->money('IDR', locale: 'id')->sortable(),
                TextColumn::make('method')->label('Ke'),
                TextColumn::make('account_name')->label('Atas nama')->copyable(),
                TextColumn::make('account_number')->label('Nomor')->copyable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (ReferralPayout $record): string => $record->statusLabel())
                    ->color(fn (string $state): string => match ($state) {
                        ReferralPayout::STATUS_PAID => 'success',
                        ReferralPayout::STATUS_REJECTED => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('admin_note')->label('Catatan')->toggleable(isToggledHiddenByDefault: true)->wrap(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    ReferralPayout::STATUS_PENDING => 'Diproses',
                    ReferralPayout::STATUS_PAID => 'Sudah ditransfer',
                    ReferralPayout::STATUS_REJECTED => 'Ditolak',
                ]),
            ])
            ->recordActions([
                self::resolve('markPaid', 'Sudah ditransfer', ReferralPayout::STATUS_PAID, 'success', 'heroicon-m-check-circle'),
                self::resolve('reject', 'Tolak', ReferralPayout::STATUS_REJECTED, 'danger', 'heroicon-m-x-circle'),
            ])
            ->emptyStateHeading('Belum ada permintaan pencairan')
            ->emptyStateDescription('Mentee Pro meminta pencairan komisi referral di Paket dan Tagihan.')
            ->emptyStateIcon('heroicon-o-banknotes');
    }

    /**
     * One decision button for a pending row.
     */
    private static function resolve(string $name, string $label, string $status, string $color, string $icon): Action
    {
        return Action::make($name)
            ->label($label)
            ->color($color)
            ->icon($icon)
            ->requiresConfirmation()
            ->visible(fn (ReferralPayout $record): bool => $record->status === ReferralPayout::STATUS_PENDING && (Auth::user()?->can('update', $record) ?? false))
            ->schema([
                Textarea::make('note')
                    ->label($status === ReferralPayout::STATUS_REJECTED ? 'Alasan (dibaca mentee)' : 'Catatan (opsional, mis. nomor transfer)')
                    ->required($status === ReferralPayout::STATUS_REJECTED)
                    ->maxLength(500),
            ])
            ->action(function (ReferralPayout $record, array $data) use ($status): void {
                $admin = Auth::user();

                if (! $admin instanceof User) {
                    return;
                }

                try {
                    app(ReferralServiceInterface::class)->resolvePayout($record, $status, $admin, isset($data['note']) ? (string) $data['note'] : null);
                    Notification::make()->title('Tersimpan')->success()->send();
                } catch (ValidationException $exception) {
                    Notification::make()->title((string) collect($exception->errors())->flatten()->first())->danger()->send();
                }
            });
    }
}

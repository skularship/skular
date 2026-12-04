<?php

namespace App\Filament\Resources\ContentChangeLogs\Tables;

use App\Contracts\ContentOverrideServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Resources\ContentChangeLogs\ContentChangeLogResource;
use App\Models\ContentChangeLog;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

/**
 * List table of the Riwayat konten resource: newest first, with a short
 * before → after preview and the Super Admin restore action.
 */
class ContentChangeLogsTable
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
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime()->sortable(),
                TextColumn::make('user.name')->label('Diubah oleh')->placeholder('-')->searchable(),
                TextColumn::make('element_label')->label('Elemen')->placeholder('-')->searchable()->wrap(),
                TextColumn::make('page')->label('Halaman')->placeholder('-')->toggleable(),
                TextColumn::make('before')
                    ->label('Sebelum')
                    ->formatStateUsing(fn (ContentChangeLog $record): string => Str::limit(ContentChangeLogResource::readable($record->before), 80))
                    ->wrap(),
                TextColumn::make('after')
                    ->label('Sesudah')
                    ->formatStateUsing(fn (ContentChangeLog $record): string => Str::limit(ContentChangeLogResource::readable($record->after), 80))
                    ->wrap(),
                TextColumn::make('reverted_at')
                    ->label('Dikembalikan')
                    ->dateTime()
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('subject_type')
                    ->label('Jenis')
                    ->options(['text' => 'Teks halaman', 'scholarship' => 'Info beasiswa']),
            ])
            ->recordActions([
                ViewAction::make(),
                self::revertAction(),
            ]);
    }

    /**
     * "Kembalikan versi ini": write the before value back (Super Admin only, logged as a new change).
     *
     * @return Action The action.
     */
    public static function revertAction(): Action
    {
        return Action::make('revert')
            ->label('Kembalikan versi ini')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription('Teks "Sebelum" akan tampil lagi di halaman mentee. Perubahan ini juga dicatat di riwayat.')
            ->visible(fn (ContentChangeLog $record): bool => $record->reverted_at === null && self::isSuperAdmin())
            ->action(function (ContentChangeLog $record): void {
                $admin = auth()->user();

                if (! $admin instanceof User) {
                    return;
                }

                try {
                    app(ContentOverrideServiceInterface::class)->revert($admin, $record);
                } catch (AuthorizationException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title('Versi sebelumnya sudah dikembalikan')->success()->send();
            });
    }

    /**
     * Whether the signed-in admin is a Super Admin.
     */
    private static function isSuperAdmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(AdminRole::SuperAdmin->value);
    }
}

<?php

namespace App\Filament\Resources\DiamondEvents\Tables;

use App\Contracts\DiamondEventServiceInterface;
use App\Models\CoinTransaction;
use App\Models\DiamondEvent;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * List table of free Diamond events with the approval state, claims so far and the "Setujui" action.
 */
class DiamondEventsTable
{
    /**
     * Add columns and actions to the table.
     *
     * @param  Table  $table  The table to configure.
     * @return Table The configured table.
     */
    public static function configure(Table $table): Table
    {
        $events = app(DiamondEventServiceInterface::class);

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable()->wrap(),
                TextColumn::make('reward')->label('Diamond')->numeric()->sortable(),
                TextColumn::make('places')
                    ->label('Tempat')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => DiamondEventServiceInterface::PLACES[DiamondEventServiceInterface::MOVED_PLACES[$state] ?? $state] ?? $state),
                TextColumn::make('claims')
                    ->label('Klaim')
                    ->state(fn (DiamondEvent $record): string => CoinTransaction::query()->where('reference', $record->claimReference())->count().($record->max_claims !== null ? ' / '.$record->max_claims : '')),
                TextColumn::make('approved_at')
                    ->label('Status')
                    ->badge()
                    ->state(fn (DiamondEvent $record): string => $record->approved_at === null ? 'Menunggu persetujuan' : 'Disetujui')
                    ->color(fn (string $state): string => $state === 'Disetujui' ? 'success' : 'warning'),
                ToggleColumn::make('is_active')->label('Aktif'),
                TextColumn::make('starts_at')->label('Mulai')->dateTime()->sortable(),
                TextColumn::make('ends_at')->label('Selesai')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(function (DiamondEvent $record) use ($events): bool {
                        $admin = Auth::user();

                        return $record->approved_at === null && $admin instanceof User && $events->canApprove($record, $admin);
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Setujui event Diamond gratis?')
                    ->modalDescription(fn (DiamondEvent $record): string => "{$record->title}: {$record->reward} Diamond per mentee".($record->max_claims !== null ? ", kuota {$record->max_claims} klaim" : ', tanpa batas kuota').'. Pastikan biayanya sudah dicek.')
                    ->action(function (DiamondEvent $record) use ($events): void {
                        $admin = Auth::user();
                        abort_unless($admin instanceof User, 403);

                        try {
                            $events->approve($record, $admin);
                        } catch (ValidationException $exception) {
                            Notification::make()->title((string) collect($exception->errors())->flatten()->first())->warning()->send();

                            return;
                        }

                        Notification::make()->title('Event disetujui dan tayang sesuai jadwal.')->success()->send();
                    }),
                EditAction::make(),
            ])
            ->emptyStateHeading('Belum ada event Diamond gratis')
            ->emptyStateDescription('Buat event, pilih tempat tampilnya, lalu minta admin lain menyetujui.')
            ->emptyStateIcon('heroicon-o-gift')
            ->emptyStateActions([
                CreateAction::make()->label('Buat event'),
            ]);
    }
}

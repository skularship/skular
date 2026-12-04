<?php

namespace App\Filament\Resources\GameStatements\Pages;

use App\Contracts\GameServiceInterface;
use App\Filament\Resources\GameStatements\GameStatementResource;
use App\Models\GameStatement;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

/**
 * List page of the game statement resource, with "Salin soal bawaan" to copy the built-in statements.
 */
class ListGameStatements extends ListRecords
{
    protected static string $resource = GameStatementResource::class;

    /**
     * Show how many statements are active and whether the game already uses them.
     */
    public function getSubheading(): ?string
    {
        $active = GameStatement::query()->where('is_active', true)->count();
        $minimum = (int) config('game.min_statements', 10);

        return $active >= $minimum
            ? "{$active} soal aktif. Game memakai soal dari sini."
            : "{$active} soal aktif. Game masih memakai soal bawaan sampai ada minimal {$minimum} soal aktif.";
    }

    /**
     * Header actions: create, and copy the built-in statements.
     *
     * @return array<int, Action|CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('importDefaults')
                ->label('Salin soal bawaan')
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Soal bawaan disalin ke tabel ini supaya bisa kamu ubah. Soal dengan teks yang sama dilewati.')
                ->visible(fn (): bool => GameStatementResource::canCreate())
                ->action(function (GameServiceInterface $game): void {
                    $added = $game->importDefaults();

                    Notification::make()->success()->title("{$added} soal ditambahkan")->send();
                }),
            CreateAction::make(),
        ];
    }
}

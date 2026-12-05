<?php

namespace App\Filament\Actions;

use App\Contracts\ScholarshipLogoServiceInterface;
use App\Models\Scholarship;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * "Ambil logo dari situs": reads the official page (scholarships.link) and stores its logo right away, replacing the
 * current one, including a logo the team uploaded (the confirmation says so). Used when the AI picked the wrong
 * image or the organiser changed its logo.
 */
class FetchScholarshipLogoAction extends Action
{
    /**
     * Build the record action.
     *
     * @param  string|null  $name  Action name.
     * @return static The configured action.
     */
    public static function make(?string $name = 'fetchScholarshipLogo'): static
    {
        return parent::make($name)
            ->label('Ambil logo dari situs')
            ->icon('heroicon-o-photo')
            ->color('gray')
            ->visible(fn (Scholarship $record): bool => filled($record->link))
            ->requiresConfirmation()
            ->modalDescription(fn (Scholarship $record): string => $record->logo_source === ScholarshipLogoServiceInterface::SOURCE_ADMIN
                ? 'Logo yang diunggah tim akan diganti dengan logo dari situs resmi. Lanjut?'
                : 'AI membaca situs resmi dan menyimpan logonya. Cek hasilnya setelah selesai.')
            ->authorize('update')
            ->action(function (Scholarship $record, ScholarshipLogoServiceInterface $logos): void {
                $logos->fetch($record, replace_admin: true)
                    ? Notification::make()->title('Logo diambil dari situs resmi')->body('Cek dulu di kolom Logo beasiswa. Kalau salah, unggah yang benar.')->success()->send()
                    : Notification::make()->title('Logo belum ketemu')->body('Situsnya tidak memuat logo yang bisa dipakai. Unggah logonya manual ya.')->warning()->send();
            });
    }
}

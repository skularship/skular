<?php

namespace App\Filament\Actions;

use App\Contracts\EmailVerificationServiceInterface;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * "Kirim ulang verifikasi" for a mentee who has not verified their email (Pengguna list and edit page).
 *
 * For mentees who report that the email never came: the team fixes the address in the form first when it is
 * mistyped, then sends a new link. Skips the mentee's cooldown but still counts towards the hourly cap bookkeeping.
 */
class ResendVerificationEmailAction extends Action
{
    /**
     * Build the record action.
     *
     * @param  string|null  $name  Action name.
     * @return static The configured action.
     */
    public static function make(?string $name = 'resendVerificationEmail'): static
    {
        return parent::make($name)
            ->label('Kirim ulang verifikasi')
            ->icon('heroicon-o-envelope')
            ->color('gray')
            ->visible(fn (User $record): bool => ! $record->hasVerifiedEmail())
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => 'Link verifikasi baru dikirim ke '.$record->email.'. Pastikan alamatnya benar dulu (tidak ada salah ketik), karena email yang gagal terkirim bisa menahan email pengguna lain selama satu jam.')
            ->authorize('update')
            ->action(function (User $record, EmailVerificationServiceInterface $verifications): void {
                $verifications->send($record, bypass_cooldown: true) === EmailVerificationServiceInterface::RESULT_SENT
                    ? Notification::make()->title('Link verifikasi dikirim')->body('Minta pengguna cek folder Spam/Promosi juga.')->success()->send()
                    : Notification::make()->title('Email belum berhasil dikirim')->body('Server email menolak atau tidak bisa dihubungi. Cek log dan Track Delivery, lalu coba lagi nanti.')->danger()->send();
            });
    }
}

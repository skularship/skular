<?php

namespace App\Livewire\Settings;

use App\Concerns\ProfileValidationRules;
use App\Contracts\EmailVerificationServiceInterface;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Settings page for name/email and email verification (route profile.edit).
 */
#[Title('Profil akun')]
class Profile extends Component
{
    use ProfileValidationRules;

    public string $name = '';

    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     *
     * A new address is unverified until the mentee opens the link, so the verification email goes out right away.
     *
     * @param  EmailVerificationServiceInterface  $verifications  Sends the verification email to a new address.
     */
    public function updateProfileInformation(EmailVerificationServiceInterface $verifications): void
    {
        $user = Auth::user();

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        $email_changed = $user->isDirty('email');

        if ($email_changed) {
            $user->email_verified_at = null;
        }

        $user->save();

        if (! $email_changed) {
            $this->dispatch('toast', variant: 'success', text: __('Profile updated.'));

            return;
        }

        $result = $verifications->sendAfterEmailChange($user);

        $this->dispatch('toast', ...$this->verificationToast($result, $verifications->lastWaitSeconds(), __('Profil disimpan. Cek email barumu untuk link verifikasi.')));
    }

    /**
     * Send an email verification notification to the current user (cooldown and hourly cap apply).
     *
     * @param  EmailVerificationServiceInterface  $verifications  Sends the verification email.
     */
    public function resendVerificationNotification(EmailVerificationServiceInterface $verifications): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $result = $verifications->send($user);

        $this->dispatch('toast', ...$this->verificationToast($result, $verifications->lastWaitSeconds(), __('A new verification link has been sent to your email address.')));
    }

    /**
     * Toast arguments for the outcome of a verification email.
     *
     * @param  string  $result  One of EmailVerificationServiceInterface::RESULT_*.
     * @param  int  $wait  Seconds to wait after RESULT_TOO_SOON.
     * @param  string  $sent_text  Text shown when the email went out.
     * @return array{variant: string, text: string}
     */
    private function verificationToast(string $result, int $wait, string $sent_text): array
    {
        return match ($result) {
            EmailVerificationServiceInterface::RESULT_TOO_SOON => [
                'variant' => 'warning',
                'text' => __('Linknya baru saja dikirim. Tunggu :wait lagi sebelum kirim ulang ya.', [
                    'wait' => $wait > 90 ? __(':count menit', ['count' => (int) ceil($wait / 60)]) : __(':count detik', ['count' => max(1, $wait)]),
                ]),
            ],
            EmailVerificationServiceInterface::RESULT_FAILED => [
                'variant' => 'danger',
                'text' => __('Email verifikasi belum berhasil dikirim. Coba lagi beberapa menit lagi.'),
            ],
            default => ['variant' => 'info', 'text' => $sent_text],
        };
    }

    /**
     * Determine whether the user still has to verify their email.
     *
     * @return bool True when verification is required and pending.
     */
    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        $user = Auth::user();

        return $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail();
    }

    /**
     * Determine whether the delete account form may be shown.
     *
     * @return bool False until a must-verify user has verified their email.
     */
    #[Computed]
    public function showDeleteUser(): bool
    {
        $user = Auth::user();

        return ! $user instanceof MustVerifyEmail || $user->hasVerifiedEmail();
    }
}

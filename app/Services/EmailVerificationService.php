<?php

namespace App\Services;

use App\Contracts\EmailVerificationServiceInterface;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Sends the account verification email (User::sendEmailVerificationNotification() delegates here).
 *
 * Why the limits: the hosting discards all outgoing mail of the domain for the rest of the hour once a few
 * deliveries failed, so repeated resends to a wrong address used to block other mentees' verification emails.
 * Every send counts towards a per-mentee cooldown and hourly cap; a mailer failure is reported and returned as
 * RESULT_FAILED instead of turning sign-up or resend into an error page. Bound as scoped so the response of the
 * same request can read lastResult().
 */
class EmailVerificationService implements EmailVerificationServiceInterface
{
    private ?string $last_result = null;

    private int $last_wait_seconds = 0;

    /**
     * Send the verification email unless the mentee is still in the cooldown or reached the hourly cap.
     *
     * @param  User  $user  The mentee with an unverified email.
     * @param  bool  $bypass_cooldown  True for admins sending it by hand (the attempt still counts).
     * @return string One of the RESULT_* constants.
     */
    public function send(User $user, bool $bypass_cooldown = false): string
    {
        $this->last_wait_seconds = 0;

        if (! $bypass_cooldown) {
            $wait = $this->secondsToWait($user);

            if ($wait > 0) {
                $this->last_wait_seconds = $wait;

                return $this->last_result = self::RESULT_TOO_SOON;
            }
        }

        RateLimiter::hit($this->cooldownKey($user), max(1, (int) config('auth.email_verification.resend_cooldown_seconds', 60)));
        RateLimiter::hit($this->hourlyKey($user), 3600);

        try {
            $user->notify(new VerifyEmail);
        } catch (Throwable $exception) {
            report($exception);

            return $this->last_result = self::RESULT_FAILED;
        }

        return $this->last_result = self::RESULT_SENT;
    }

    /**
     * Restart the cooldown after the email changed, then send the verification email to the new address.
     *
     * The hourly cap stays, so changing the address cannot be used to send unlimited emails.
     *
     * @param  User  $user  The mentee whose email was just saved (unverified).
     * @return string One of the RESULT_* constants.
     */
    public function sendAfterEmailChange(User $user): string
    {
        RateLimiter::clear($this->cooldownKey($user));

        return $this->send($user);
    }

    /**
     * Fix the address of a mentee who has not verified yet (e.g. a typo at sign-up) and send a new email.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  string  $email  The validated new address.
     * @return string One of the RESULT_* constants.
     */
    public function changeUnverifiedEmail(User $user, string $email): string
    {
        if ($user->hasVerifiedEmail()) {
            return $this->last_result = self::RESULT_FAILED;
        }

        $user->forceFill([
            'email' => $email,
            'email_verified_at' => null,
        ])->save();

        return $this->sendAfterEmailChange($user);
    }

    /**
     * The outcome of the last send in this request, or null when nothing was attempted.
     */
    public function lastResult(): ?string
    {
        return $this->last_result;
    }

    /**
     * Seconds the mentee must wait after a RESULT_TOO_SOON (0 otherwise).
     */
    public function lastWaitSeconds(): int
    {
        return $this->last_wait_seconds;
    }

    /**
     * Seconds until the next email may go out: the cooldown first, then the hourly cap.
     */
    private function secondsToWait(User $user): int
    {
        if (RateLimiter::tooManyAttempts($this->cooldownKey($user), 1)) {
            return max(1, RateLimiter::availableIn($this->cooldownKey($user)));
        }

        $max_per_hour = max(1, (int) config('auth.email_verification.max_per_hour', 5));

        if (RateLimiter::tooManyAttempts($this->hourlyKey($user), $max_per_hour)) {
            return max(1, RateLimiter::availableIn($this->hourlyKey($user)));
        }

        return 0;
    }

    /**
     * Rate limiter key of the wait between two emails.
     */
    private function cooldownKey(User $user): string
    {
        return 'email-verification:cooldown:'.$user->getKey();
    }

    /**
     * Rate limiter key of the hourly cap.
     */
    private function hourlyKey(User $user): string
    {
        return 'email-verification:hour:'.$user->getKey();
    }
}

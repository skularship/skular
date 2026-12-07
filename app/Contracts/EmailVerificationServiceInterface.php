<?php

namespace App\Contracts;

use App\Models\User;

/**
 * Sends the account verification email without ever breaking the request: limited per mentee (cooldown + hourly
 * cap from auth.email_verification), mailer failures reported instead of thrown, and the outcome kept for the
 * response that follows (Fortify resend, settings page, admin action).
 */
interface EmailVerificationServiceInterface
{
    /** The verification email was handed to the mailer. */
    public const string RESULT_SENT = 'sent';

    /** Nothing sent: the mentee must wait (lastWaitSeconds()). */
    public const string RESULT_TOO_SOON = 'too_soon';

    /** The mailer refused or could not be reached; the failure was reported. */
    public const string RESULT_FAILED = 'failed';

    /**
     * Send the verification email unless the mentee is still in the cooldown or reached the hourly cap.
     *
     * @param  User  $user  The mentee with an unverified email.
     * @param  bool  $bypass_cooldown  True for admins sending it by hand (the attempt still counts).
     * @return string One of the RESULT_* constants.
     */
    public function send(User $user, bool $bypass_cooldown = false): string;

    /**
     * Restart the cooldown after the email changed, then send the verification email to the new address.
     *
     * @param  User  $user  The mentee whose email was just saved (unverified).
     * @return string One of the RESULT_* constants.
     */
    public function sendAfterEmailChange(User $user): string;

    /**
     * Fix the address of a mentee who has not verified yet (e.g. a typo at sign-up) and send a new email.
     *
     * The caller validates the address. Verified mentees are left untouched and get RESULT_FAILED.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  string  $email  The validated new address.
     * @return string One of the RESULT_* constants.
     */
    public function changeUnverifiedEmail(User $user, string $email): string;

    /**
     * The outcome of the last send in this request, or null when nothing was attempted.
     */
    public function lastResult(): ?string;

    /**
     * Seconds the mentee must wait after a RESULT_TOO_SOON (0 otherwise).
     */
    public function lastWaitSeconds(): int;
}

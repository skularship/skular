<?php

namespace App\Http\Controllers\Auth;

use App\Concerns\ProfileValidationRules;
use App\Contracts\EmailVerificationServiceInterface;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * "Salah alamat email? Ganti di sini" on the verification notice (route verification.email.update).
 *
 * A mentee who mistyped the address at sign-up could only press "Kirim ulang", and every resend to the wrong
 * address counted as a failed delivery against the hosting's hourly limit. Here they fix the address (same rules as
 * sign-up, including App\Rules\DeliverableEmail) and get a new verification email right away.
 */
class ChangeUnverifiedEmailController extends Controller
{
    use ProfileValidationRules;

    /**
     * Save the corrected address and send a new verification email.
     *
     * @param  Request  $request  The signed-in mentee's form post.
     * @param  EmailVerificationServiceInterface  $verifications  Sends the new verification email.
     * @return RedirectResponse Back to the verification notice with a status.
     *
     * @throws ValidationException When the address is invalid, taken or cannot receive mail.
     */
    public function __invoke(Request $request, EmailVerificationServiceInterface $verifications): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate(['email' => $this->emailRules($user->id)]);

        $result = $verifications->changeUnverifiedEmail($user, (string) $validated['email']);

        return redirect()->route('verification.notice')->with('status', match ($result) {
            EmailVerificationServiceInterface::RESULT_SENT => 'verification-email-changed',
            EmailVerificationServiceInterface::RESULT_TOO_SOON => 'verification-email-changed-wait',
            default => 'verification-failed',
        })->with('verification_wait', $verifications->lastWaitSeconds());
    }
}

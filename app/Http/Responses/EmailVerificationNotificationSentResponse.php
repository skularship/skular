<?php

namespace App\Http\Responses;

use App\Contracts\EmailVerificationServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse as EmailVerificationNotificationSentResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify response after "Kirim ulang email verifikasi": tells the mentee whether the email went out, whether they
 * must wait (cooldown or hourly cap) or whether sending failed, instead of always claiming it was sent.
 */
class EmailVerificationNotificationSentResponse implements EmailVerificationNotificationSentResponseContract
{
    /**
     * Inject the verification sender that handled this request.
     */
    public function __construct(private readonly EmailVerificationServiceInterface $verifications) {}

    /**
     * Create an HTTP response that represents the object.
     *
     * The parameter stays untyped because the Fortify contract declares it without a type.
     *
     * @param  Request  $request  The resend request.
     * @return Response Back to the verification notice with a status.
     */
    public function toResponse($request): Response
    {
        /** @var Request $request */
        $result = $this->verifications->lastResult();
        $wait = $this->verifications->lastWaitSeconds();

        if ($request->wantsJson()) {
            return match ($result) {
                EmailVerificationServiceInterface::RESULT_TOO_SOON => new JsonResponse(['retry_after' => $wait], 429),
                EmailVerificationServiceInterface::RESULT_FAILED => new JsonResponse('', 503),
                default => new JsonResponse('', 202),
            };
        }

        return match ($result) {
            EmailVerificationServiceInterface::RESULT_TOO_SOON => back()
                ->with('status', 'verification-too-soon')
                ->with('verification_wait', $wait),
            EmailVerificationServiceInterface::RESULT_FAILED => back()->with('status', 'verification-failed'),
            default => back()->with('status', Fortify::VERIFICATION_LINK_SENT),
        };
    }
}

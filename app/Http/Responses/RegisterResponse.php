<?php

namespace App\Http\Responses;

use App\Contracts\ActivityTrackerInterface;
use App\Enums\ActivityName;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify register response: every new mentee starts with the scholarship profiling
 * (keputusan Farhan 2026-12-07), which gives a one-time Diamond gift when finished. New accounts stay signed in on
 * the device (remember me).
 */
class RegisterResponse implements RegisterResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     *
     * The parameter stays untyped because the Fortify contract declares it
     * without a type; adding one would break the interface signature.
     *
     * @param  Request  $request  The authenticated request.
     * @return Response A redirect to the intended page.
     */
    public function toResponse($request): Response
    {
        /** @var Request $request */
        $user = $request->user();

        if ($user instanceof User) {
            app(ActivityTrackerInterface::class)->track(ActivityName::Registered, user: $user);
            // Revisi 2026-12-10 (Farhan): stay signed in on this device (like Google sign-in), so returning mentees
            // never have to log in again after the session lifetime.
            Auth::guard('web')->login($user, remember: true);
        }

        return redirect()->intended(route('profiling', absolute: false));
    }
}

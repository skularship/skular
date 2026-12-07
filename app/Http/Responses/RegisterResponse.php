<?php

namespace App\Http\Responses;

use App\Contracts\ActivityTrackerInterface;
use App\Enums\ActivityName;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify register response: every new mentee starts with the scholarship profiling
 * (keputusan Farhan 2026-12-07), which gives a one-time Diamond gift when finished.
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
        }

        return redirect()->intended(route('profiling', absolute: false));
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only the nightly repair agent (Feedback T3) reach /agent/support: a bearer token equal to
 * config('support.agent.token'). With no token configured the routes answer 404, as if they did not exist.
 */
class AuthenticateSupportAgent
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = config('support.agent.token');

        if (! is_string($token) || strlen($token) < 32) {
            abort(404);
        }

        if (! hash_equals($token, (string) $request->bearerToken())) {
            abort(401);
        }

        return $next($request);
    }
}

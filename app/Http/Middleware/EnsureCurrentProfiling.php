<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Profiling ulang (revisi 2026-12-10): a mentee who finished profiling before the current version
 * (config('profiling.version')) is sent to the profiling page once, in "ulang" mode with the answers prefilled.
 * Only full GET page visits are redirected (never Livewire updates or JSON), and the profiling page itself stays open.
 */
class EnsureCurrentProfiling
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User
            || ! config('profiling.enforce', true)
            || ! $request->isMethod('GET')
            || $request->expectsJson()
            || $request->routeIs('profiling')
            || ! $user->needsReprofiling()) {
            return $next($request);
        }

        $request->session()->put('url.intended', $request->fullUrl());

        return redirect()->route('profiling', ['ulang' => 1]);
    }
}

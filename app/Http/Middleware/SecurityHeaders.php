<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Add conservative, framework-safe security headers to every response.
 *
 * A Content-Security-Policy is intentionally not set here: Livewire, Filament
 * and Alpine rely on inline bootstrap scripts, so a restrictive policy needs a
 * dedicated nonce strategy and per-panel testing before it can be enabled.
 * When a CSP is added, allow the GA4 tag (resources/views/partials/analytics):
 * https://www.googletagmanager.com in script-src and https://*.google-analytics.com
 * plus https://*.googletagmanager.com in connect-src/img-src.
 */
class SecurityHeaders
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            // The microphone is allowed for this site only: "Curhat pakai suara" and Try Out Speaking transcribe in the
            // browser (no audio reaches the server). With microphone=() Chrome refused without ever asking.
            'Permissions-Policy' => 'camera=(), microphone=(self), geolocation=()',
            'X-Permitted-Cross-Domain-Policies' => 'none',
        ];

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // Only advertise HSTS after the request actually arrived over HTTPS;
        // sending it on a plain-HTTP local/test host would poison the browser.
        if ($request->isSecure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains',
            );
        }

        return $response;
    }
}

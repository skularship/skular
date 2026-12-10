<?php

use App\Http\Middleware\BlockAbusiveBots;
use App\Http\Middleware\EnsureCurrentProfiling;
use App\Http\Middleware\EnsureLegalConsent;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ShowUnderConstruction;
use App\Http\Middleware\TrackPageView;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Server-to-server webhooks: no session, cookies or CSRF, but throttled.
            Route::middleware('throttle:120,1')->group(base_path('routes/payments.php'));

            // Feedback T3: the nightly repair agent (bearer token, no session), see routes/agent.php.
            Route::middleware('throttle:30,1')->group(base_path('routes/agent.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        // Revisi 2026-12-05: AI crawlers and scrapers are refused on the web pages (config/bots.php). Webhooks and
        // /up are outside the web group.
        $middleware->web(append: [BlockAbusiveBots::class, TrackPageView::class]);

        // The cookie banner choice is written by resources/js/cookie-consent.js,
        // so it must stay readable (unencrypted). Keep in sync with config/legal.php.
        $middleware->encryptCookies(except: ['skular_cookie_consent']);

        $middleware->alias([
            'legal.consent' => EnsureLegalConsent::class,
            'profiling.current' => EnsureCurrentProfiling::class,
            'under.construction' => ShowUnderConstruction::class,
        ]);

        // Run the under construction page before auth, so guests opening a
        // mentee page see it directly instead of a redirect to the login form.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: ShowUnderConstruction::class,
        );

        // Keep the readiness endpoint reachable while the app is in
        // maintenance mode; the liveness route (/up) is excluded by Laravel.
        $middleware->preventRequestsDuringMaintenance(['health']);

        // Behind a load balancer or reverse proxy, Laravel must trust the
        // proxy headers to detect HTTPS, generate secure URLs and set secure
        // cookies. This stays empty by default so a misconfigured deployment
        // cannot trust arbitrary X-Forwarded-* headers.
        // The closure also runs for the console kernel, before the config
        // repository exists, so fall back to the process environment there.
        $trusted_proxies = app()->bound('config')
            ? config('app.trusted_proxies')
            : getenv('TRUSTED_PROXIES');

        if (is_string($trusted_proxies) && $trusted_proxies !== '') {
            $middleware->trustProxies(
                at: $trusted_proxies === '*'
                    ? '*'
                    : array_map('trim', explode(',', $trusted_proxies)),
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

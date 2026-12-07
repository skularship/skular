<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps other companies' AI crawlers and bulk scrapers away from the web pages (revisi 2026-12-05, config/bots.php).
 * Known AI agents and scraping tools get 403, guests are limited to a number of page views per minute per IP, and
 * every response says "noai, noimageai". Skular's own fetcher (SkularBot) and search engines pass untouched.
 */
class BlockAbusiveBots
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // The readiness probe stays reachable for any monitor.
        if (! config('bots.enabled', true) || $request->is('health') || $this->isQaRun($request)) {
            return $next($request);
        }

        if ($this->isBlockedAgent((string) $request->userAgent())) {
            return $this->refuse(Response::HTTP_FORBIDDEN);
        }

        if ($this->tooManyGuestViews($request)) {
            return $this->refuse(Response::HTTP_TOO_MANY_REQUESTS, ['Retry-After' => '60']);
        }

        $response = $next($request);

        if (! $response->headers->has('X-Robots-Tag')) {
            $response->headers->set('X-Robots-Tag', 'noai, noimageai');
        }

        return $response;
    }

    /**
     * Whether the request comes from the team's QA crawler: the `X-Skular-QA` header matches `bots.qa_token`
     * (staging only; an empty token turns this off).
     */
    private function isQaRun(Request $request): bool
    {
        $token = (string) config('bots.qa_token', '');
        $sent = (string) $request->header('X-Skular-QA', '');

        return $token !== '' && $sent !== '' && hash_equals($token, $sent);
    }

    /**
     * Whether the User-Agent belongs to an AI crawler or a scraping tool (and not to our own fetcher).
     */
    private function isBlockedAgent(string $agent): bool
    {
        if ($agent === '') {
            return false;
        }

        /** @var array<int, string> $allow */
        $allow = config('bots.allow', []);

        if (Str::contains($agent, $allow, ignoreCase: true)) {
            return false;
        }

        /** @var array<int, string> $ai_agents */
        $ai_agents = config('bots.ai_agents', []);
        /** @var array<int, string> $scrapers */
        $scrapers = config('bots.scrapers', []);

        return Str::contains($agent, [...$ai_agents, ...$scrapers], ignoreCase: true);
    }

    /**
     * Count one page view of a guest; true once the per-minute limit of the IP is passed. Livewire updates and
     * signed-in users are not counted.
     */
    private function tooManyGuestViews(Request $request): bool
    {
        $limit = (int) config('bots.guest_per_minute', 120);

        if ($limit < 1 || $request->user() !== null || $request->hasHeader('X-Livewire') || ! $request->isMethod('GET')) {
            return false;
        }

        $key = 'bots:guest:'.sha1((string) $request->ip());

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return true;
        }

        RateLimiter::hit($key, 60);

        return false;
    }

    /**
     * A short plain refusal (no page, nothing to copy).
     *
     * @param  array<string, string>  $headers
     */
    private function refuse(int $status, array $headers = []): Response
    {
        return response('Akses otomatis tidak diizinkan.', $status, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, noai, noimageai',
            ...$headers,
        ]);
    }
}

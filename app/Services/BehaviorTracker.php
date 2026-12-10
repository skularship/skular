<?php

namespace App\Services;

use App\Contracts\BehaviorTrackerInterface;
use App\Models\PageView;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * First-party page-view tracking (revisi 2026-12-05). A visit lives in the session (30 minutes idle = new visit)
 * and carries its source: utm_source when given, otherwise the referrer host mapped by config('behavior.sources'),
 * otherwise "direct". Each page view stores the previous page of the same visit so the admin can see flows.
 */
class BehaviorTracker implements BehaviorTrackerInterface
{
    private const IDLE_MINUTES = 30;

    private const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|headless|lighthouse|monitor|curl|wget|python|http-client/i';

    /**
     * Whether this request is a page view worth recording (GET page, not admin/assets/bots).
     *
     * @param  Request  $request  The incoming request.
     */
    public function shouldTrack(Request $request): bool
    {
        if (! (bool) config('behavior.enabled', true) || ! $request->isMethod('GET') || ! $request->hasSession()) {
            return false;
        }

        if ($request->ajax() && ! $request->headers->has('X-Livewire-Navigate')) {
            return false;
        }

        if (preg_match(self::BOT_PATTERN, (string) $request->userAgent()) === 1) {
            return false;
        }

        $path = ltrim($request->path(), '/');

        foreach ((array) config('behavior.excluded_prefixes', []) as $prefix) {
            if ($path !== '' && str_starts_with($path, (string) $prefix)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Record one page view. Never throws: tracking must not break the page.
     *
     * @param  Request  $request  The page request (session started).
     * @param  string  $token  Random id the page sends back with its visible time.
     */
    public function recordView(Request $request, string $token): void
    {
        try {
            $session = $request->session();
            $now = now();
            $path = Str::limit('/'.ltrim($request->path(), '/'), 180, '');
            $last_at = $session->get('behavior.last_at');
            $is_new_visit = ! is_int($last_at) || $now->getTimestamp() - $last_at > self::IDLE_MINUTES * 60 || ! is_string($session->get('behavior.visit'));
            $incoming = $this->incomingSource($request);

            // A new visit, or an external link / campaign in the middle of one, starts a new visit with that source.
            if ($is_new_visit || $incoming !== null) {
                $session->put('behavior.visit', Str::random(40));
                $session->put('behavior.source', $incoming['source'] ?? 'direct');
                $session->put('behavior.referrer', $incoming['referrer'] ?? null);
                $session->put('behavior.campaign', $incoming['campaign'] ?? null);
                $session->put('behavior.landing', $path);
                $session->forget('behavior.last_path');
            }

            // First touch of this browser, kept for the account created later in the session.
            if (! $session->has('behavior.first_source')) {
                $session->put('behavior.first_source', $session->get('behavior.source'));
                $session->put('behavior.first_campaign', $session->get('behavior.campaign'));
                $session->put('behavior.first_landing', $path);
            }

            $user = $request->user();

            PageView::query()->create([
                'token' => $token,
                'user_id' => $user instanceof User ? $user->id : null,
                'visit_key' => (string) $session->get('behavior.visit'),
                'path' => $path,
                'route_name' => Str::limit((string) $request->route()?->getName(), 90, '') ?: null,
                // Keputusan Farhan 2026-12-08: which Daftar view this visit used (jalan | simpel), to compare them.
                'variant' => $user instanceof User && $request->route()?->getName() === 'dashboard' ? $user->daftarView() : null,
                'previous_path' => $session->get('behavior.last_path'),
                'source' => (string) $session->get('behavior.source', 'direct'),
                'referrer_host' => $session->get('behavior.referrer'),
                'utm_campaign' => $session->get('behavior.campaign'),
                'device' => preg_match('/Mobi|Android|iPhone|iPad/i', (string) $request->userAgent()) === 1 ? 'mobile' : 'desktop',
                'viewed_at' => $now,
            ]);

            $session->put('behavior.last_path', $path);
            $session->put('behavior.last_at', $now->getTimestamp());

            if ($user instanceof User) {
                $this->attribute($user, $request);
            }
        } catch (Throwable $exception) {
            Log::warning('Page view tracking failed', ['exception' => $exception::class]);
        }
    }

    /**
     * Store the visible time of a page view of the current visit; keeps the largest value, capped.
     *
     * @param  string  $token  The page view token.
     * @param  int  $seconds  Visible seconds so far.
     * @param  string|null  $visit_key  The current visit id from the session; other visits' rows are ignored.
     */
    public function recordDuration(string $token, int $seconds, ?string $visit_key): void
    {
        if ($visit_key === null || $visit_key === '') {
            return;
        }

        $seconds = max(0, min($seconds, (int) config('behavior.max_duration_seconds', 1800)));

        PageView::query()
            ->where('token', $token)
            ->where('visit_key', $visit_key)
            ->where(fn ($query) => $query->whereNull('duration_seconds')->orWhere('duration_seconds', '<', $seconds))
            ->update(['duration_seconds' => $seconds]);
    }

    /**
     * Give a user without one the first-touch source of the current visit.
     *
     * @param  User  $user  The signed-in user.
     * @param  Request  $request  The current request (session started).
     */
    public function attribute(User $user, Request $request): void
    {
        if ($user->acquisition_source !== null || ! $request->hasSession()) {
            return;
        }

        $session = $request->session();
        $source = $session->get('behavior.first_source');

        if (! is_string($source)) {
            return;
        }

        $user->forceFill([
            'acquisition_source' => $source,
            'acquisition_campaign' => $session->get('behavior.first_campaign'),
            'acquisition_landing' => $session->get('behavior.first_landing'),
        ])->saveQuietly();
    }

    /**
     * The source carried by this request: a utm_source, or an external referrer. Null for internal or no referrer.
     *
     * @param  Request  $request  The page request.
     * @return array{source: string, referrer: string|null, campaign: string|null}|null
     */
    private function incomingSource(Request $request): ?array
    {
        $campaign = $this->clean($request->query('utm_campaign'), 80);
        $utm = $this->clean($request->query('utm_source'), 40);
        $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        $referrer = is_string($referrer) ? Str::lower(Str::limit($referrer, 120, '')) : null;

        if ($referrer !== null && ($referrer === Str::lower($request->getHost()) || $referrer === parse_url((string) config('app.url'), PHP_URL_HOST))) {
            $referrer = null;
        }

        if ($utm !== null) {
            return ['source' => Str::lower($utm), 'referrer' => $referrer, 'campaign' => $campaign];
        }

        if ($referrer === null) {
            return null;
        }

        foreach ((array) config('behavior.sources', []) as $fragment => $label) {
            if (str_contains($referrer, (string) $fragment)) {
                return ['source' => (string) $label, 'referrer' => $referrer, 'campaign' => $campaign];
            }
        }

        return ['source' => Str::limit('lainnya:'.preg_replace('/^www\./', '', $referrer), 40, ''), 'referrer' => $referrer, 'campaign' => $campaign];
    }

    /**
     * A short, plain query value or null.
     *
     * @param  mixed  $value  Raw query value.
     * @param  int  $max  Maximum length.
     */
    private function clean(mixed $value, int $max): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim((string) preg_replace('/[^A-Za-z0-9 _.\-]/', '', $value));

        return $value === '' ? null : Str::limit($value, $max, '');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\ActivityTrackerInterface;
use App\Contracts\GoogleAuthServiceInterface;
use App\Enums\ActivityName;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

/**
 * Google OAuth sign-in (routes auth.google.redirect / auth.google.callback).
 *
 * Account linking lives in GoogleAuthService; when the Google credentials are
 * not configured both actions send the mentee back to the login page.
 *
 * Revisi 2026-12-09 (masukan Farhan: "login Google sering error di percobaan pertama, kedua baru bisa"): the OAuth
 * state lives in the session cookie of the host the mentee started on. Starting on another host than the callback
 * (www vs tanpa www, staging alias) or with an expired session made the first callback fail with an invalid state,
 * and the error page then sat on the callback host, so the second try worked. Now the redirect first moves to the
 * callback host, and an invalid state is retried once automatically before any error is shown.
 */
class GoogleAuthController extends Controller
{
    /**
     * @param  GoogleAuthServiceInterface  $google_auth_service  Links or creates the mentee for a Google account.
     */
    public function __construct(
        private readonly GoogleAuthServiceInterface $google_auth_service,
    ) {}

    /**
     * Session flag: the invalid-state retry already happened in this attempt.
     */
    private const RETRIED_KEY = 'google_auth.retried';

    /**
     * Redirect the mentee to Google's consent screen.
     */
    public function redirect(): SymfonyRedirectResponse
    {
        if (! $this->google_auth_service->isConfigured()) {
            return $this->unavailable();
        }

        $callback_host = parse_url((string) config('services.google.redirect'), PHP_URL_HOST);

        // Store the state in the cookie of the host Google sends the mentee back to.
        if (is_string($callback_host) && $callback_host !== '' && strcasecmp($callback_host, request()->getHost()) !== 0) {
            $scheme = parse_url((string) config('services.google.redirect'), PHP_URL_SCHEME) ?: 'https';
            $port = parse_url((string) config('services.google.redirect'), PHP_URL_PORT);

            return redirect()->away($scheme.'://'.$callback_host.($port ? ':'.$port : '').route('auth.google.redirect', absolute: false));
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the Google callback and sign the mentee in.
     */
    public function callback(): RedirectResponse
    {
        if (! $this->google_auth_service->isConfigured()) {
            return $this->unavailable();
        }

        try {
            try {
                $google_user = Socialite::driver('google')->user();
            } catch (InvalidStateException $exception) {
                if (! session()->pull(self::RETRIED_KEY, false)) {
                    // A stale or missing state: start again once, silently (Google usually skips the consent screen).
                    session()->put(self::RETRIED_KEY, true);

                    return redirect()->route('auth.google.redirect');
                }

                throw $exception;
            }

            $user = $this->google_auth_service->resolveUser([
                'id' => $google_user->getId(),
                'name' => $google_user->getName(),
                'email' => $google_user->getEmail(),
                // Google only returns email_verified in the raw user payload.
                // The service refuses to link an existing local account to an
                // unverified Google address, which would allow account takeover.
                'email_verified' => $google_user instanceof AbstractUser
                    && (bool) ($google_user->getRaw()['email_verified'] ?? false),
                'avatar' => $google_user->getAvatar(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
            session()->forget(self::RETRIED_KEY);

            return redirect()
                ->route('login')
                ->withErrors(['google' => 'Gagal masuk dengan Google. Tekan "Lanjut dengan Google" sekali lagi ya.']);
        }

        session()->forget(self::RETRIED_KEY);
        Auth::login($user, remember: true);
        session()->regenerate();

        if ($user->wasRecentlyCreated) {
            app(ActivityTrackerInterface::class)->track(ActivityName::Registered, ['via' => 'google'], $user);
        }

        return redirect()->to(
            $user->hasCompletedProfile()
                ? route('dashboard', absolute: false)
                : route('profiling', absolute: false),
        );
    }

    /**
     * Fail gracefully when Google credentials are missing.
     */
    private function unavailable(): RedirectResponse
    {
        return redirect()
            ->route('login')
            ->withErrors(['google' => 'Login dengan Google sedang tidak tersedia. Silakan gunakan email dan kata sandi.']);
    }
}

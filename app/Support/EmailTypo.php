<?php

namespace App\Support;

/**
 * Spots typos in the domain of popular email providers ("gmail.con", "gmial.com", "yahoo.comp") and suggests the
 * address the mentee most likely meant.
 *
 * A typo address cannot receive the verification email, and every failed delivery counts towards the hosting's
 * "max defers and failures per hour" limit, after which all outgoing mail of the domain is discarded. Catching the
 * typo at sign-up keeps one wrong address from blocking everyone else's verification email.
 */
final class EmailTypo
{
    /**
     * Popular providers by their main label, with the domain suggested when the mentee mistyped it.
     *
     * @var array<string, string>
     */
    private const array PROVIDERS = [
        'gmail' => 'gmail.com',
        'yahoo' => 'yahoo.com',
        'hotmail' => 'hotmail.com',
        'outlook' => 'outlook.com',
        'icloud' => 'icloud.com',
    ];

    /**
     * Providers that only exist under one domain: any other ending of the same label is a typo.
     *
     * @var array<int, string>
     */
    private const array SINGLE_DOMAIN_PROVIDERS = ['gmail', 'icloud'];

    /**
     * Real domains that are never reported, even when they look like a typo of a provider above.
     *
     * @var array<int, string>
     */
    private const array KNOWN_DOMAINS = [
        'gmail.com', 'googlemail.com',
        'yahoo.com', 'yahoo.co.id', 'yahoo.co.uk', 'yahoo.co.jp', 'yahoo.com.sg', 'yahoo.com.my', 'ymail.com', 'rocketmail.com',
        'hotmail.com', 'hotmail.co.uk', 'outlook.com', 'outlook.co.id', 'live.com', 'msn.com',
        'icloud.com', 'me.com', 'mac.com',
        'mail.com', 'email.com', 'gmx.com', 'aol.com', 'proton.me', 'protonmail.com', 'yandex.com', 'zoho.com',
    ];

    /**
     * Suggest the corrected address when the domain looks like a typo of a popular provider.
     *
     * @param  string  $email  The address as typed by the mentee.
     * @return string|null The corrected address, or null when the domain looks fine.
     */
    public static function suggestion(string $email): ?string
    {
        $at = strrpos($email, '@');

        if ($at === false) {
            return null;
        }

        $local = substr($email, 0, $at);
        $domain = strtolower(trim(substr($email, $at + 1)));

        if ($local === '' || $domain === '' || in_array($domain, self::KNOWN_DOMAINS, true)) {
            return null;
        }

        $suggested_domain = self::suggestDomain($domain);

        return $suggested_domain === null ? null : $local.'@'.$suggested_domain;
    }

    /**
     * Find the provider domain a mistyped domain most likely meant.
     *
     * @param  string  $domain  Lowercase domain that is not a known real domain.
     * @return string|null The provider domain, or null when nothing matches.
     */
    private static function suggestDomain(string $domain): ?string
    {
        $dot = strpos($domain, '.');
        $label = $dot === false ? $domain : substr($domain, 0, $dot);
        $suffix = $dot === false ? '' : substr($domain, $dot + 1);

        foreach (self::PROVIDERS as $provider => $canonical) {
            if ($label === $provider) {
                // "gmail.con", "gmail.co.id": gmail and icloud only live on .com. Other providers have country
                // domains, so only an ending close to "com" ("con", "cpm", "comp") is treated as a typo.
                $mistyped_ending = in_array($provider, self::SINGLE_DOMAIN_PROVIDERS, true)
                    || levenshtein($suffix, 'com') <= 2;

                return $mistyped_ending ? $canonical : null;
            }
        }

        if (in_array($label, self::knownLabels(), true)) {
            return null;
        }

        foreach (self::PROVIDERS as $provider => $canonical) {
            if (! self::looksLike($label, $provider)) {
                continue;
            }

            $same_ending = $provider.'.'.$suffix;

            return in_array($same_ending, self::KNOWN_DOMAINS, true) ? $same_ending : $canonical;
        }

        return null;
    }

    /**
     * Whether a label is a near miss of a provider label: one wrong, missing or extra letter (two for long labels),
     * or the same letters in a different order ("gmial").
     */
    private static function looksLike(string $label, string $provider): bool
    {
        if ($label === '') {
            return false;
        }

        $allowed = strlen($provider) >= 7 ? 2 : 1;

        if (levenshtein($label, $provider) <= $allowed) {
            return true;
        }

        $label_letters = str_split($label);
        $provider_letters = str_split($provider);
        sort($label_letters);
        sort($provider_letters);

        return $label_letters === $provider_letters;
    }

    /**
     * The first label of every known real domain ("mail", "ymail", "live"), which is never reported as a typo.
     *
     * @return array<int, string>
     */
    private static function knownLabels(): array
    {
        return array_map(fn (string $domain): string => explode('.', $domain)[0], self::KNOWN_DOMAINS);
    }
}

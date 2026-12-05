<?php

namespace App\Support;

/**
 * URL helpers for reading third-party pages safely: only http(s) addresses whose every resolved IP is public, and
 * relative links resolved against the page address. Shared by the scholarship research and the logo fetcher.
 */
class PublicUrl
{
    /**
     * Whether a URL is http(s) and every address of its host is public (no local or private network).
     */
    public static function isPublic(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || ! isset($parts['host'])) {
            return false;
        }

        $host = $parts['host'];
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : (gethostbynamel($host) ?: []);

        if ($addresses === []) {
            return false;
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve a link against the page address; only http(s) results are kept.
     */
    public static function resolve(string $href, string $base): ?string
    {
        if (preg_match('#^https?://#i', $href) === 1) {
            return mb_substr($href, 0, 500);
        }

        if (str_starts_with($href, 'mailto:') || str_starts_with($href, 'javascript:') || str_starts_with($href, 'tel:') || str_starts_with($href, 'data:')) {
            return null;
        }

        $parts = parse_url($base);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($href, '//')) {
            return $parts['scheme'].':'.$href;
        }

        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }

        $dir = rtrim(dirname($parts['path'] ?? '/'), '/');

        return $origin.$dir.'/'.$href;
    }
}

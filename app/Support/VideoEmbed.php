<?php

namespace App\Support;

/**
 * Turns a YouTube or Google Drive link pasted by the team into an embeddable
 * player URL, so event recordings and live classes play inside Skular.
 * Any other link returns null and is shown as a normal outbound link.
 */
class VideoEmbed
{
    /**
     * Build the player URL for a YouTube (watch, youtu.be, live, shorts,
     * embed) or Google Drive file link.
     *
     * @param  string|null  $url  The link pasted in the admin.
     * @return string|null The iframe src, or null when the link cannot be embedded.
     */
    public static function url(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '' || ! preg_match('#^https?://#i', $url)) {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $host = preg_replace('/^(www\.|m\.)/', '', $host) ?? $host;
        $path = (string) ($parts['path'] ?? '');

        if ($host === 'youtu.be') {
            return self::youtube(trim($path, '/'));
        }

        if (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            parse_str((string) ($parts['query'] ?? ''), $query);

            if ($path === '/watch' && is_string($query['v'] ?? null)) {
                return self::youtube($query['v']);
            }

            if (preg_match('#^/(?:live|shorts|embed)/([^/?]+)#', $path, $match)) {
                return self::youtube($match[1]);
            }

            return null;
        }

        if ($host === 'drive.google.com' && preg_match('#/file/d/([A-Za-z0-9_-]+)#', $path, $match)) {
            return 'https://drive.google.com/file/d/'.$match[1].'/preview';
        }

        return null;
    }

    /**
     * Player URL for a YouTube video id, or null when the id is not valid.
     *
     * @param  string  $id  The video id.
     * @return string|null The privacy-enhanced embed URL.
     */
    private static function youtube(string $id): ?string
    {
        if (! preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)) {
            return null;
        }

        return 'https://www.youtube-nocookie.com/embed/'.$id.'?rel=0';
    }
}

<?php

namespace App\Services;

use App\Contracts\LandingAnnouncementServiceInterface;
use App\Models\LandingAnnouncement;
use Carbon\CarbonImmutable;

/**
 * Announcement bar on the landing page (the rotating messages above the
 * navbar). Rows are cached through ContentCache as plain arrays; the time
 * window is applied on every read so a cached list never shows an expired or
 * not-yet-started message.
 */
class LandingAnnouncementService implements LandingAnnouncementServiceInterface
{
    /**
     * Most messages the bar rotates through.
     */
    public const MAX_MESSAGES = 5;

    /**
     * Get the announcements to show right now, in admin order.
     *
     * @return array<int, array{id: int, message: string, link_url: string|null, link_label: string|null}>
     */
    public function current(): array
    {
        /** @var array<int, array{id: int, message: string, link_url: string|null, link_label: string|null, starts_at: string|null, ends_at: string|null}> $rows */
        $rows = ContentCache::remember('landing_announcements', fn (): array => LandingAnnouncement::query()
            ->activeOrdered()
            ->get()
            ->map(fn (LandingAnnouncement $announcement): array => [
                'id' => $announcement->id,
                'message' => $announcement->message,
                'link_url' => $announcement->link_url,
                'link_label' => $announcement->link_label,
                'starts_at' => $announcement->starts_at?->toIso8601String(),
                'ends_at' => $announcement->ends_at?->toIso8601String(),
            ])
            ->all());

        $now = CarbonImmutable::now();
        $current = [];

        foreach ($rows as $row) {
            if ($row['starts_at'] !== null && CarbonImmutable::parse($row['starts_at'])->isAfter($now)) {
                continue;
            }

            if ($row['ends_at'] !== null && CarbonImmutable::parse($row['ends_at'])->isBefore($now)) {
                continue;
            }

            $link = self::safeLink($row['link_url']);

            $current[] = [
                'id' => $row['id'],
                'message' => $row['message'],
                'link_url' => $link,
                'link_label' => $link !== null && filled($row['link_label']) ? $row['link_label'] : null,
            ];

            if (count($current) === self::MAX_MESSAGES) {
                break;
            }
        }

        return $current;
    }

    /**
     * Keep a link only when it is an http(s) URL, a root-relative path or an in-page anchor.
     *
     * Anything else (javascript:, data:, protocol-relative //host) is dropped,
     * so a typo or a pasted script in the admin can never reach the page.
     *
     * @param  string|null  $url  The link saved by the admin.
     * @return string|null The link, or null when it is empty or unsafe.
     */
    public static function safeLink(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        if (preg_match('#^https?://[^\s]+$#i', $url) === 1) {
            return $url;
        }

        if (preg_match('#^/(?!/)[^\s]*$#', $url) === 1 || preg_match('#^\#[\w-]+$#', $url) === 1) {
            return $url;
        }

        return null;
    }
}

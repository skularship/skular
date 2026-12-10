<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * The red dot for the last feature change (config('feature_update'), revisi 2026-12-10). Only one change is marked at a
 * time: a new key replaces the old one, so dots never stack. Seen state lives in the mentee's browser (localStorage),
 * no table.
 */
final class FeatureUpdate
{
    /**
     * The current change, or null when there is none or it expired.
     *
     * @return array{key: string, nav: string, title: string}|null
     */
    public static function current(): ?array
    {
        $key = config('feature_update.key');
        $nav = config('feature_update.nav');
        $until = config('feature_update.until');

        if (! is_string($key) || $key === '' || ! is_string($nav) || $nav === '') {
            return null;
        }

        if (is_string($until) && $until !== '') {
            try {
                if (CarbonImmutable::now()->greaterThan(CarbonImmutable::parse($until, 'Asia/Jakarta')->endOfDay())) {
                    return null;
                }
            } catch (Throwable) {
                return null;
            }
        }

        $title = config('feature_update.title');

        return ['key' => $key, 'nav' => $nav, 'title' => is_string($title) ? $title : __('Ada yang baru')];
    }

    /**
     * The change marked on this menu item, or null.
     *
     * @param  string  $nav  MainNavigation key.
     * @return array{key: string, nav: string, title: string}|null
     */
    public static function forNav(string $nav): ?array
    {
        $current = self::current();

        return $current !== null && $current['nav'] === $nav ? $current : null;
    }

    /**
     * Whether the current request is inside the menu that holds the change (opening it counts as seen).
     *
     * @return array{key: string, nav: string, title: string}|null The change seen on this page, or null.
     */
    public static function seenHere(): ?array
    {
        $current = self::current();

        if ($current === null) {
            return null;
        }

        foreach (MainNavigation::links() as $link) {
            if ($link['key'] === $current['nav'] && request()->routeIs($link['pattern'])) {
                return $current;
            }
        }

        return null;
    }
}

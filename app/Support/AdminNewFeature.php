<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Red "Baru" marker for new admin features (keputusan Farhan 2026-12-09: "kalau ada fitur/tombol baru di dashboard
 * admin, kasih dot merah sebagai info"). Each feature key in config('admin_new_features') has the date (WIB) until
 * which its menu item or button shows the marker; afterwards it disappears by itself. Add a key with every new admin
 * menu or button.
 */
final class AdminNewFeature
{
    /**
     * Badge text for Filament navigation items/actions, or null when the feature is no longer new.
     *
     * @param  string  $key  Key of config('admin_new_features').
     */
    public static function badge(string $key): ?string
    {
        return self::isNew($key) ? 'Baru' : null;
    }

    /**
     * Whether the feature still counts as new.
     *
     * @param  string  $key  Key of config('admin_new_features').
     */
    public static function isNew(string $key): bool
    {
        $until = config('admin_new_features.'.$key);

        if (! is_string($until) || trim($until) === '') {
            return false;
        }

        try {
            return CarbonImmutable::now()->lessThanOrEqualTo(CarbonImmutable::parse($until, 'Asia/Jakarta')->endOfDay());
        } catch (Throwable) {
            return false;
        }
    }
}

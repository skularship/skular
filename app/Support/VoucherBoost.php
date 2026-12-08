<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Promo Desember (keputusan Farhan 2026-12-08): while config('voucher.boost.until') (WIB) has not passed, the boost
 * values replace the normal voucher config (bigger surprise vouchers, a more generous Pro Lucky Draw, more tickets),
 * so every reader (VoucherService, Toko, promo banner, admin form) sees the same numbers. Applied at boot after the
 * Pengaturan Situs overrides; afterwards the normal values come back by themselves. Diamond keeps its own weights
 * (voucher.diamond_spin_weights) and is never boosted.
 */
final class VoucherBoost
{
    /**
     * Whether the promo is running now.
     */
    public static function active(?CarbonImmutable $now = null): bool
    {
        $until = config('voucher.boost.until');

        if (! is_string($until) || trim($until) === '') {
            return false;
        }

        try {
            $end = CarbonImmutable::parse($until, 'Asia/Jakarta');
        } catch (Throwable) {
            return false;
        }

        return ($now ?? CarbonImmutable::now())->lessThanOrEqualTo($end);
    }

    /**
     * The end of the promo, or null when there is none.
     */
    public static function until(): ?CarbonImmutable
    {
        if (! self::active()) {
            return null;
        }

        return CarbonImmutable::parse((string) config('voucher.boost.until'), 'Asia/Jakarta');
    }

    /**
     * Put the boost values into config when the promo runs. Safe to call more than once.
     */
    public static function apply(): void
    {
        if (! self::active()) {
            return;
        }

        /** @var array<string, mixed> $boost */
        $boost = (array) config('voucher.boost', []);
        $values = [];

        foreach (['min_percent', 'max_percent', 'spins_per_day', 'spin_weights'] as $key) {
            if (array_key_exists($key, $boost)) {
                $values["voucher.{$key}"] = $boost[$key];
            }
        }

        foreach (['nudge', 'surprise'] as $group) {
            foreach ((array) ($boost[$group] ?? []) as $key => $value) {
                $values["voucher.{$group}.{$key}"] = $value;
            }
        }

        config($values);
    }
}

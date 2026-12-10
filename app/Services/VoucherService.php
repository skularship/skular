<?php

namespace App\Services;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Exceptions\PaymentException;
use App\Models\CoinTransaction;
use App\Models\Order;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\VoucherCode;
use App\Models\VoucherSpin;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Vouchers: claims (one per account per code, max_claims guarded with lockForUpdate), daily gacha / mini game spins
 * (lockForUpdate on the user row so parallel spins cannot pass the daily limit), and the discount at checkout. The
 * outcome of a spin is drawn here, never in the browser.
 */
class VoucherService implements VoucherServiceInterface
{
    /**
     * Sources of a gacha / mini game win (an extra discount that stacks).
     *
     * @var array<int, string>
     */
    public const GACHA_SOURCES = ['gacha', 'tebak', 'tap', 'hold', 'timing'];

    /** Revisi 2026-12-06: sources (and spin games) of the separate Diamond Lucky Draw: "d_" + the game. */
    public const DIAMOND_GACHA_SOURCES = ['d_gacha', 'd_tebak', 'd_tap', 'd_hold', 'd_timing'];

    /** Revisi 2026-12-06: the time-limited Diamond discount offered when the balance runs short. */
    public const RESCUE_SOURCE = 'rescue';

    /**
     * {@inheritDoc}
     */
    public function claim(User $user, string $code): UserVoucher
    {
        $code = Str::upper(trim(preg_replace('/[^A-Za-z0-9\-]/', '', $code) ?? ''));

        if ($code === '') {
            throw ValidationException::withMessages(['voucher' => __('Ketik kode vouchernya dulu.')]);
        }

        return DB::transaction(function () use ($user, $code): UserVoucher {
            $voucher_code = VoucherCode::query()->where('code', $code)->lockForUpdate()->first();

            if (! $voucher_code instanceof VoucherCode || ! $voucher_code->isClaimable()) {
                throw ValidationException::withMessages(['voucher' => __('Kodenya nggak ketemu atau udah habis. Cek lagi ya.')]);
            }

            if (UserVoucher::query()->where('user_id', $user->id)->where('voucher_code_id', $voucher_code->id)->exists()) {
                throw ValidationException::withMessages(['voucher' => __('Kode ini udah kamu klaim sebelumnya.')]);
            }

            $voucher_code->increment('claimed_count');

            $expires = $voucher_code->valid_hours !== null
                ? CarbonImmutable::now()->addHours($voucher_code->valid_hours)
                : $voucher_code->ends_at;

            return $this->issue($user, $this->clamp($voucher_code->percent), 'claim', $expires, $voucher_code->id);
        });
    }

    /**
     * {@inheritDoc}
     */
    public function spin(User $user, string $game, string $target = self::TARGET_PRO): array
    {
        $game = in_array($game, self::GACHA_SOURCES, true) ? $game : 'gacha';
        $target = $target === self::TARGET_DIAMOND ? self::TARGET_DIAMOND : self::TARGET_PRO;
        $game = $target === self::TARGET_DIAMOND ? 'd_'.$game : $game;

        return DB::transaction(function () use ($user, $game, $target): array {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $left = $this->spinsLeft($user, $target);

            if ($left <= 0) {
                throw ValidationException::withMessages(['spin' => __('Kesempatan hari ini udah habis. Balik lagi besok ya!')]);
            }

            $percent = $this->draw($target);
            $voucher = $percent > 0
                ? $this->issue($user, $percent, $game, CarbonImmutable::now()->addHours((int) config('voucher.spin_valid_hours', 3)))
                : null;

            VoucherSpin::query()->create([
                'user_id' => $user->id,
                'game' => $game,
                'percent' => $voucher?->percent,
                'user_voucher_id' => $voucher?->id,
            ]);

            return ['voucher' => $voucher, 'spins_left' => $left - 1];
        });
    }

    /**
     * {@inheritDoc}
     */
    public function spinsLeft(User $user, string $target = self::TARGET_PRO): int
    {
        $used = VoucherSpin::query()
            ->where('user_id', $user->id)
            ->whereIn('game', $target === self::TARGET_DIAMOND ? self::DIAMOND_GACHA_SOURCES : self::GACHA_SOURCES)
            ->where('created_at', '>=', CarbonImmutable::now()->startOfDay())
            ->count();

        // Diamond keeps its own tickets (keputusan Farhan 2026-12-08: Promo Desember only boosts Pro).
        $per_day = $target === self::TARGET_DIAMOND
            ? (int) config('voucher.diamond_spins_per_day', config('voucher.spins_per_day', 3))
            : (int) config('voucher.spins_per_day', 3);

        return max(0, $per_day - $used);
    }

    /**
     * {@inheritDoc}
     */
    public function usable(User $user): Collection
    {
        return UserVoucher::query()
            ->where('user_id', $user->id)
            ->whereNotIn('source', [...self::GACHA_SOURCES, ...self::DIAMOND_GACHA_SOURCES])
            ->usable()
            ->orderByDesc('percent')
            ->orderBy('expires_at')
            ->get();
    }

    /**
     * {@inheritDoc}
     */
    public function bestBoost(User $user): ?UserVoucher
    {
        return UserVoucher::query()
            ->where('user_id', $user->id)
            ->whereIn('source', self::GACHA_SOURCES)
            ->usable()
            ->orderByDesc('percent')
            ->orderBy('expires_at')
            ->first();
    }

    /**
     * {@inheritDoc}
     */
    public function forBoost(User $user, int $boost_id): UserVoucher
    {
        $boost = UserVoucher::query()->where('user_id', $user->id)->whereIn('source', self::GACHA_SOURCES)->find($boost_id);

        if (! $boost instanceof UserVoucher || ! $boost->isUsable()) {
            throw PaymentException::promoInvalid(__('Diskon gacha-mu udah hangus. Main lagi buat dapet yang baru ya.'));
        }

        return $boost;
    }

    /**
     * {@inheritDoc}
     */
    public function discount(UserVoucher $voucher, int $amount): int
    {
        // The Diamond rescue has its own cap (coins.rescue.percent, max 50); every other voucher stays in min..max.
        $percent = $voucher->source === self::RESCUE_SOURCE ? max(1, min(50, $voucher->percent)) : $this->clamp($voucher->percent);

        return max(0, min($amount, intdiv($amount * $percent, 100)));
    }

    /**
     * {@inheritDoc}
     */
    public function forCheckout(User $user, int $voucher_id): UserVoucher
    {
        $voucher = UserVoucher::query()->where('user_id', $user->id)->whereNotIn('source', [...self::GACHA_SOURCES, ...self::DIAMOND_GACHA_SOURCES])->find($voucher_id);

        if (! $voucher instanceof UserVoucher || ! $voucher->isUsable()) {
            throw PaymentException::promoInvalid(__('Voucher ini udah nggak berlaku. Pilih voucher lain ya.'));
        }

        return $voucher;
    }

    /**
     * Give a non-Pro mentee a personal discount code (Pro nudge), at most one per interval and per_day a day.
     *
     * @param  User  $user  The mentee.
     * @param  string  $trigger  timer | step.
     * @return array{voucher: UserVoucher, fresh: bool}|null
     */
    public function nudge(User $user, string $trigger): ?array
    {
        $entitlements = app(EntitlementServiceInterface::class);

        if (! $entitlements->premiumEnabled() || $entitlements->isPro($user)) {
            return null;
        }

        $wait = $trigger === 'step'
            ? (int) config('voucher.nudge.step_cooldown_minutes', 2)
            : (int) config('voucher.nudge.interval_minutes', 7);

        return DB::transaction(function () use ($user, $wait): ?array {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $latest = UserVoucher::query()->where('user_id', $user->id)->where('source', 'nudge')->latest('id')->first();
            $today = UserVoucher::query()->where('user_id', $user->id)->where('source', 'nudge')
                ->where('created_at', '>=', CarbonImmutable::now()->startOfDay())->count();
            // 30 seconds of slack: the browser timer and the server clock never tick exactly together.
            $waiting = $latest instanceof UserVoucher && $latest->created_at !== null
                && $latest->created_at->gt(CarbonImmutable::now()->subMinutes($wait)->addSeconds(30));

            if ($waiting || $today >= (int) config('voucher.nudge.per_day', 5)) {
                $best = UserVoucher::query()->where('user_id', $user->id)->where('source', 'nudge')
                    ->usable()->orderByDesc('percent')->orderBy('expires_at')->first();

                return $best instanceof UserVoucher ? ['voucher' => $best, 'fresh' => false] : null;
            }

            $percent = $this->effortPercent($user) ?? max((int) config('voucher.min_percent', 5), $this->drawFrom((array) config('voucher.nudge.weights', [5 => 1])));
            $voucher = $this->issue($user, $percent, 'nudge', CarbonImmutable::now()->addHours((int) config('voucher.nudge.valid_hours', 24)));

            return ['voucher' => $voucher, 'fresh' => true];
        });
    }

    /**
     * {@inheritDoc}
     */
    public function surprise(User $user): ?UserVoucher
    {
        $entitlements = app(EntitlementServiceInterface::class);

        if (! (bool) config('voucher.surprise.enabled', true) || ! $entitlements->premiumEnabled() || $entitlements->isPro($user)) {
            return null;
        }

        return DB::transaction(function () use ($user): ?UserVoucher {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            if (UserVoucher::query()->where('user_id', $user->id)->where('source', 'surprise')->exists()) {
                return null;
            }

            /** @var array<int, int> $weights */
            $weights = (array) config('voucher.surprise.weights', [5 => 1]);
            $percent = max((int) config('voucher.min_percent', 5), $this->drawFrom($weights));

            return $this->issue($user, $percent, 'surprise', CarbonImmutable::now()->addHours((int) config('voucher.surprise.valid_hours', 24)));
        });
    }

    /**
     * {@inheritDoc}
     */
    public function diamondRescue(User $user): ?UserVoucher
    {
        if (! (bool) config('coins.rescue.enabled', true) || ! app(EntitlementServiceInterface::class)->premiumEnabled()) {
            return null;
        }

        return DB::transaction(function () use ($user): ?UserVoucher {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $usable = UserVoucher::query()->where('user_id', $user->id)->where('source', self::RESCUE_SOURCE)->usable()
                ->orderByDesc('percent')->first();

            if ($usable instanceof UserVoucher) {
                return $usable;
            }

            $today = UserVoucher::query()->where('user_id', $user->id)->where('source', self::RESCUE_SOURCE)
                ->where('created_at', '>=', CarbonImmutable::now()->startOfDay())->count();

            if ($today >= (int) config('coins.rescue.per_day', 1)) {
                return null;
            }

            return $this->issue(
                $user,
                max(1, min(50, (int) config('coins.rescue.percent', 20))),
                self::RESCUE_SOURCE,
                CarbonImmutable::now()->addMinutes(max(1, (int) config('coins.rescue.valid_minutes', 30))),
            );
        });
    }

    /**
     * {@inheritDoc}
     */
    public function bestDiamondBoost(User $user): ?UserVoucher
    {
        return UserVoucher::query()
            ->where('user_id', $user->id)
            ->whereIn('source', [...self::DIAMOND_GACHA_SOURCES, self::RESCUE_SOURCE])
            ->usable()
            ->orderByDesc('percent')
            ->orderBy('expires_at')
            ->first();
    }

    /**
     * {@inheritDoc}
     */
    public function forDiamondBoost(User $user, int $boost_id): UserVoucher
    {
        $boost = UserVoucher::query()->where('user_id', $user->id)->whereIn('source', [...self::DIAMOND_GACHA_SOURCES, self::RESCUE_SOURCE])->find($boost_id);

        if (! $boost instanceof UserVoucher || ! $boost->isUsable()) {
            throw PaymentException::promoInvalid(__('Diskonnya udah hangus. Cek lagi harga terbarunya ya.'));
        }

        return $boost;
    }

    /**
     * {@inheritDoc}
     */
    public function markUsed(Order $order): void
    {
        $ids = array_values(array_filter([$order->user_voucher_id, $order->gacha_voucher_id]));

        if ($ids === []) {
            return;
        }

        UserVoucher::query()->whereKey($ids)->whereNull('used_at')->update(['used_at' => CarbonImmutable::now()]);
    }

    /**
     * Create a voucher with a fun, personal, unique code (keputusan Farhan 2026-12-08), e.g. RAKA-GASPOL55.
     */
    private function issue(User $user, int $percent, string $source, ?CarbonImmutable $expires, ?int $voucher_code_id = null): UserVoucher
    {
        $code = $this->personalCode($user, $percent);

        return UserVoucher::query()->create([
            'user_id' => $user->id,
            'voucher_code_id' => $voucher_code_id,
            'code' => $code,
            'percent' => $percent,
            'source' => $source,
            'expires_at' => $expires,
        ]);
    }

    /**
     * {NAMA}-{KATA}{PERSEN}: the first name in capitals (letters only, max 8, "PEJUANG" without a name) and a slang
     * word from config('voucher.code_words'); two random digits are added only when the code is taken. Max 24 chars.
     */
    public function personalCode(User $user, int $percent): string
    {
        $first = Str::of((string) $user->name)->ascii()->explode(' ')->first() ?? '';
        $name = Str::substr(Str::upper((string) preg_replace('/[^A-Za-z]/', '', (string) $first)), 0, 8);
        $name = mb_strlen($name) >= 2 ? $name : 'PEJUANG';
        /** @var list<string> $words */
        $words = array_values(array_filter((array) config('voucher.code_words', []), 'is_string')) ?: ['GASPOL'];

        for ($try = 0; $try < 30; $try++) {
            $word = Str::substr(Str::upper($words[random_int(0, count($words) - 1)]), 0, 8);
            $code = "{$name}-{$word}{$percent}".($try < 6 ? '' : (string) random_int(10, 99));

            if (! UserVoucher::query()->where('code', $code)->exists()) {
                return $code;
            }
        }

        return 'SKL'.Str::upper(Str::random(9));
    }

    /**
     * Draw a spin outcome: the Pro Lucky Draw from config('voucher.spin_weights') (boosted during Promo Desember),
     * the Diamond one from config('voucher.diamond_spin_weights') with its own cap (keputusan Farhan: Diamond tetap).
     */
    private function draw(string $target = self::TARGET_PRO): int
    {
        if ($target === self::TARGET_DIAMOND) {
            /** @var array<int, int> $weights */
            $weights = (array) config('voucher.diamond_spin_weights', config('voucher.spin_weights', [0 => 1]));

            return min($this->drawFrom($weights), (int) config('voucher.diamond_max_percent', 15));
        }

        /** @var array<int, int> $weights */
        $weights = (array) config('voucher.spin_weights', [0 => 1]);

        return $this->drawFrom($weights);
    }

    /**
     * How much real effort the mentee put in: Diamond rewards earned from effort (complete experience stories,
     * profiling, steps, submissions, stage results; reason "effort" in the ledger).
     *
     * @return int Number of effort rewards.
     */
    public function effortScore(User $user): int
    {
        return CoinTransaction::query()->where('user_id', $user->id)->where('reason', EffortRewardService::REASON)
            // Feedback rewards are thanks, not preparation effort.
            ->where('reference', 'not like', 'effort:mentor_feedback:%')
            ->where('reference', 'not like', 'effort:match_feedback:%')
            ->where('reference', 'not like', 'effort:step_feedback:%')
            ->count();
    }

    /**
     * Percent of a Pro nudge from the mentee's effort (config('voucher.nudge.effort_tiers')): the highest tier the
     * effort score reaches, a random pick inside its range (keputusan Farhan 2026-12-09: higher for more effort,
     * varied, never a zonk). Null when no tiers are configured.
     */
    private function effortPercent(User $user): ?int
    {
        $tiers = array_values(array_filter((array) config('voucher.nudge.effort_tiers', []), fn ($tier): bool => is_array($tier) && count($tier) >= 3));

        if ($tiers === []) {
            return null;
        }

        $score = $this->effortScore($user);
        $range = $tiers[0];

        foreach ($tiers as $tier) {
            if ($score >= (int) $tier[0]) {
                $range = $tier;
            }
        }

        $low = (int) min($range[1], $range[2]);
        $high = (int) max($range[1], $range[2]);

        return $this->clamp(random_int($low, $high));
    }

    /**
     * Weighted draw over percent => weight, clamped to the voucher range. Keputusan Farhan 2026-12-09: never a zonk,
     * so a 0% outcome (or a zero weight) is ignored; with nothing left the smallest discount is given.
     *
     * @param  array<int, int>  $weights  Percent => weight.
     * @return int The percent (always above 0).
     */
    private function drawFrom(array $weights): int
    {
        $weights = array_filter($weights, fn ($weight, $percent): bool => (int) $percent > 0 && (int) $weight > 0, ARRAY_FILTER_USE_BOTH);

        if ($weights === []) {
            return $this->clamp((int) config('voucher.min_percent', 5));
        }

        $total = array_sum($weights);
        $roll = random_int(1, max(1, $total));

        foreach ($weights as $percent => $weight) {
            $roll -= $weight;

            if ($roll <= 0) {
                return $this->clamp((int) $percent);
            }
        }

        return $this->clamp((int) array_key_last($weights));
    }

    /**
     * Keep a percent inside the allowed range.
     */
    private function clamp(int $percent): int
    {
        return max((int) config('voucher.min_percent', 5), min((int) config('voucher.max_percent', 15), $percent));
    }
}

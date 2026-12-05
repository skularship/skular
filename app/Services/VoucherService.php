<?php

namespace App\Services;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Exceptions\PaymentException;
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
    public function spin(User $user, string $game): array
    {
        $game = in_array($game, self::GACHA_SOURCES, true) ? $game : 'gacha';

        return DB::transaction(function () use ($user, $game): array {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $left = $this->spinsLeft($user);

            if ($left <= 0) {
                throw ValidationException::withMessages(['spin' => __('Kesempatan hari ini udah habis. Balik lagi besok ya!')]);
            }

            $percent = $this->draw();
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
    public function spinsLeft(User $user): int
    {
        $used = VoucherSpin::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', CarbonImmutable::now()->startOfDay())
            ->count();

        return max(0, (int) config('voucher.spins_per_day', 3) - $used);
    }

    /**
     * {@inheritDoc}
     */
    public function usable(User $user): Collection
    {
        return UserVoucher::query()
            ->where('user_id', $user->id)
            ->whereNotIn('source', self::GACHA_SOURCES)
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
        return max(0, min($amount, intdiv($amount * $this->clamp($voucher->percent), 100)));
    }

    /**
     * {@inheritDoc}
     */
    public function forCheckout(User $user, int $voucher_id): UserVoucher
    {
        $voucher = UserVoucher::query()->where('user_id', $user->id)->whereNotIn('source', self::GACHA_SOURCES)->find($voucher_id);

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

            /** @var array<int, int> $weights */
            $weights = (array) config('voucher.nudge.weights', [5 => 1]);
            $percent = max((int) config('voucher.min_percent', 5), $this->drawFrom($weights));
            $voucher = $this->issue($user, $percent, 'nudge', CarbonImmutable::now()->addHours((int) config('voucher.nudge.valid_hours', 24)));

            return ['voucher' => $voucher, 'fresh' => true];
        });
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
     * Create a voucher with a short unique code.
     */
    private function issue(User $user, int $percent, string $source, ?CarbonImmutable $expires, ?int $voucher_code_id = null): UserVoucher
    {
        do {
            $code = 'SKL'.Str::upper(Str::random(7));
        } while (UserVoucher::query()->where('code', $code)->exists());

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
     * Draw a spin outcome from config('voucher.spin_weights').
     */
    private function draw(): int
    {
        /** @var array<int, int> $weights */
        $weights = (array) config('voucher.spin_weights', [0 => 1]);

        return $this->drawFrom($weights);
    }

    /**
     * Weighted draw over percent => weight (0 = nothing), clamped to the voucher range.
     *
     * @param  array<int, int>  $weights  Percent => weight.
     * @return int The percent, or 0.
     */
    private function drawFrom(array $weights): int
    {
        $total = array_sum($weights);
        $roll = random_int(1, max(1, $total));

        foreach ($weights as $percent => $weight) {
            $roll -= $weight;

            if ($roll <= 0) {
                return $percent === 0 ? 0 : $this->clamp((int) $percent);
            }
        }

        return 0;
    }

    /**
     * Keep a percent inside the allowed range.
     */
    private function clamp(int $percent): int
    {
        return max((int) config('voucher.min_percent', 5), min((int) config('voucher.max_percent', 15), $percent));
    }
}

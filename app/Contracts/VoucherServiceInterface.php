<?php

namespace App\Contracts;

use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\User;
use App\Models\UserVoucher;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Vouchers (revisi 2026-12-06): claim a published code, play the checkout gacha / mini game (a few chances a day,
 * won discounts last a few hours), pick a voucher at checkout and mark it used once the order is paid. Every number
 * is decided here on the server. A gacha win is an extra discount ("diskon tambahan", source gacha | tebak) that
 * stacks with a claimed voucher and a referral code; the best one still valid is applied by itself.
 */
interface VoucherServiceInterface
{
    /**
     * Claim a published code once per account.
     *
     * @throws ValidationException When the code is unknown, over, or already claimed.
     */
    public function claim(User $user, string $code): UserVoucher;

    /**
     * Lucky Draw whose win discounts the Pro plan.
     */
    public const TARGET_PRO = 'pro';

    /**
     * Lucky Draw whose win discounts Diamond purchases (revisi 2026-12-06: separate from the Pro draw).
     */
    public const TARGET_DIAMOND = 'diamond';

    /**
     * Spend one chance on the gacha / mini game of one target. Each target has its own tickets per day and its win
     * only discounts that target.
     *
     * @param  string  $game  gacha | tebak | tap | hold | timing
     * @param  string  $target  TARGET_PRO | TARGET_DIAMOND
     * @return array{voucher: UserVoucher|null, spins_left: int}
     *
     * @throws ValidationException When no chance is left today.
     */
    public function spin(User $user, string $game, string $target = self::TARGET_PRO): array;

    /**
     * Chances left today for one target.
     *
     * @param  string  $target  TARGET_PRO | TARGET_DIAMOND
     */
    public function spinsLeft(User $user, string $target = self::TARGET_PRO): int;

    /**
     * The mentee's usable claimed vouchers (not gacha wins), best first.
     *
     * @return Collection<int, UserVoucher>
     */
    public function usable(User $user): Collection;

    /**
     * The best gacha discount of this mentee that is still valid, or null.
     */
    public function bestBoost(User $user): ?UserVoucher;

    /**
     * Load a gacha discount of this mentee that may be used now.
     *
     * @throws PaymentException When it is not theirs, not a gacha win, used or expired.
     */
    public function forBoost(User $user, int $boost_id): UserVoucher;

    /**
     * Rupiah taken off an amount by a voucher.
     */
    public function discount(UserVoucher $voucher, int $amount): int;

    /**
     * Load a claimed voucher of this mentee that may be used now.
     *
     * @throws PaymentException When it is not theirs, used or expired.
     */
    public function forCheckout(User $user, int $voucher_id): UserVoucher;

    /**
     * Mark the order's voucher and gacha discount as used (called when the order is paid).
     */
    public function markUsed(Order $order): void;

    /**
     * Pro nudge (revisi 2026-12-07): give a non-Pro mentee a personal discount code. Keputusan Farhan 2026-12-09: the
     * percent follows the mentee's effort (effortScore() through config('voucher.nudge.effort_tiers'), a random pick in
     * the tier range), the weights in config('voucher.nudge.weights') are only the fallback. "timer" waits config('voucher.nudge.interval_minutes') since the last nudge,
     * "step" waits step_cooldown_minutes; within the wait, or past the daily cap, the best usable nudge code is
     * returned again instead of a new one. Null for Pro accounts or while premium is off.
     *
     * @param  User  $user  The mentee.
     * @param  string  $trigger  timer | step.
     * @return array{voucher: UserVoucher, fresh: bool}|null The code to show and whether it was just issued.
     */
    public function nudge(User $user, string $trigger): ?array;

    /**
     * How much real effort the mentee put in: the number of effort Diamond rewards in the ledger.
     *
     * @param  User  $user  The mentee.
     * @return int Effort score.
     */
    public function effortScore(User $user): int;

    /**
     * Surprise voucher (revisi 2026-12-06): the first time a non-Pro mentee opens the "where do I get a code" info in
     * Toko, one personal voucher arrives (config('voucher.surprise')). Once per account, under a lock on the user row.
     *
     * @param  User  $user  The mentee.
     * @return UserVoucher|null The new voucher, or null when it was already given, the account is Pro or premium is off.
     */
    public function surprise(User $user): ?UserVoucher;

    /**
     * A fun, personal voucher code for this mentee (keputusan Farhan 2026-12-08), e.g. RAKA-GASPOL55: first name,
     * a slang word from config('voucher.code_words') and the percent; unique, at most 24 characters.
     *
     * @param  User  $user  The mentee.
     * @param  int  $percent  The voucher percent.
     * @return string The unused code.
     */
    public function personalCode(User $user, int $percent): string;

    /**
     * Diamond rescue (revisi 2026-12-06): when a Diamond payment fails for lack of balance, a real time-limited
     * discount on buying Diamond (config('coins.rescue'), source "rescue"), at most rescue.per_day new ones a day.
     * The usable one is returned again while it lasts. Null while premium or the rescue is off, or past the cap.
     *
     * @param  User  $user  The mentee.
     * @return UserVoucher|null The rescue discount to show.
     */
    public function diamondRescue(User $user): ?UserVoucher;

    /**
     * The best discount still valid for a Diamond purchase: the Diamond Lucky Draw win or the Diamond rescue.
     *
     * @param  User  $user  The mentee.
     * @return UserVoucher|null The best one, or null.
     */
    public function bestDiamondBoost(User $user): ?UserVoucher;

    /**
     * A Lucky Draw or rescue discount of this mentee that can still be used on Diamond.
     *
     * @throws PaymentException When it is not theirs, used or expired.
     */
    public function forDiamondBoost(User $user, int $boost_id): UserVoucher;
}

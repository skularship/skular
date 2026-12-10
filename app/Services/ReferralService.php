<?php

namespace App\Services;

use App\Contracts\ReferralServiceInterface;
use App\Data\PriceQuote;
use App\Enums\AdminRole;
use App\Enums\OrderStatus;
use App\Exceptions\PaymentException;
use App\Mail\ReferralPayoutRequestedMail;
use App\Models\Order;
use App\Models\ReferralCode;
use App\Models\ReferralCommission;
use App\Models\ReferralPayout;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Creates referral codes and validates them at checkout.
 *
 * Rules (revisi 2026-12-05): only the 12 month plan, 10% of the current price, never your own code, and an
 * account can use a referral code once. It stacks with a voucher code and the gacha discount (CheckoutService).
 */
class ReferralService implements ReferralServiceInterface
{
    /**
     * Discount in percent, taken from the current price (the first layer of the discount stack).
     */
    public const PERCENT = 10;

    /**
     * Plan that accepts a referral code.
     */
    public const ELIGIBLE_PLAN = 'pro_12bln';

    /**
     * Get the mentee's own code, creating it the first time.
     */
    public function codeFor(User $user): ReferralCode
    {
        $existing = ReferralCode::query()->where('user_id', $user->id)->first();

        if ($existing instanceof ReferralCode) {
            return $existing;
        }

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return ReferralCode::query()->create(['user_id' => $user->id, 'code' => $this->generate($user, $attempt)]);
            } catch (UniqueConstraintViolationException) {
                $existing = ReferralCode::query()->where('user_id', $user->id)->first();

                if ($existing instanceof ReferralCode) {
                    return $existing;
                }
            }
        }

        throw PaymentException::promoInvalid(__('Kode referral belum bisa dibuat. Coba lagi.'));
    }

    /**
     * Check a code typed by a buyer and work out the discount for the given price.
     *
     * @return array{code: ReferralCode, discount: int}
     *
     * @throws PaymentException When the code cannot be used.
     */
    public function apply(User $buyer, string $code, PriceQuote $quote): array
    {
        $referral = $this->find($buyer, $code);

        if ($quote->code !== self::ELIGIBLE_PLAN) {
            throw PaymentException::promoInvalid(__('Kode referral hanya untuk paket 12 bulan.'));
        }

        if ($this->usedBefore($buyer, diamond: false)) {
            throw PaymentException::promoInvalid(__('Kamu sudah pernah memakai kode referral.'));
        }

        return ['code' => $referral, 'discount' => (int) round($quote->amount * self::PERCENT / 100)];
    }

    /**
     * {@inheritDoc}
     */
    public function applyToDiamond(User $buyer, string $code, int $amount): array
    {
        $referral = $this->find($buyer, $code);

        if ($this->usedBefore($buyer, diamond: true)) {
            throw PaymentException::promoInvalid(__('Kode referral untuk Diamond sudah pernah kamu pakai.'));
        }

        return ['code' => $referral, 'discount' => (int) round(max(0, $amount) * self::PERCENT / 100)];
    }

    /**
     * The typed code, if it exists and is not the buyer's own.
     *
     * @throws PaymentException When the code is unknown or the buyer's own.
     */
    private function find(User $buyer, string $code): ReferralCode
    {
        $referral = ReferralCode::query()->where('code', Str::upper(trim($code)))->first();

        if (! $referral instanceof ReferralCode) {
            throw PaymentException::promoInvalid(__('Kode referral tidak ditemukan.'));
        }

        if ($referral->user_id === $buyer->id) {
            throw PaymentException::promoInvalid(__('Kamu tidak bisa memakai kodemu sendiri.'));
        }

        return $referral;
    }

    /**
     * Whether a paid order already used a referral code: the plan and Diamond each have their own one use.
     */
    private function usedBefore(User $buyer, bool $diamond): bool
    {
        return Order::query()
            ->where('user_id', $buyer->id)
            ->whereNotNull('referrer_user_id')
            ->where('status', OrderStatus::Paid)
            ->whereHas('product', fn (Builder $query): Builder => $diamond
                ? $query->where('coin_amount', '>', 0)
                : $query->where(fn (Builder $plan): Builder => $plan->whereNull('coin_amount')->orWhere('coin_amount', '<=', 0)))
            ->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function changeCode(User $user, string $code): ReferralCode
    {
        $code = Str::upper(preg_replace('/\s+/u', '', $code) ?? '');
        $min = (int) config('referral.code_min', 4);
        $max = (int) config('referral.code_max', 16);
        $fail = fn (string $message): ValidationException => ValidationException::withMessages(['code' => $message]);

        if (preg_match('/^[A-Z0-9]+$/', $code) !== 1 || strlen($code) < $min || strlen($code) > $max) {
            throw $fail(__('Pakai :min-:max huruf atau angka, tanpa spasi dan simbol.', ['min' => $min, 'max' => $max]));
        }

        foreach ((array) config('referral.blocked_words', []) as $word) {
            if (str_contains($code, Str::upper((string) $word))) {
                throw $fail(__('Kode ini mirip kode tim Skular. Coba yang lain, ya.'));
            }
        }

        return DB::transaction(function () use ($user, $code, $fail): ReferralCode {
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $current = $this->codeFor($user);

            if ($current->code === $code) {
                return $current;
            }

            if ($this->changesLeft($user) <= 0) {
                throw $fail($this->wasUsed($user)
                    ? __('Kodemu sudah dipakai teman, jadi tidak bisa diganti lagi.')
                    : __('Jatah ganti kodemu sudah habis.'));
            }

            if (ReferralCode::query()->where('code', $code)->exists()) {
                throw $fail(__('Kode ini sudah dipakai orang lain. Coba tambah angka atau kata lain.'));
            }

            $current->forceFill(['code' => $code, 'changes_used' => $current->changes_used + 1])->save();

            return $current;
        });
    }

    /**
     * {@inheritDoc}
     */
    public function changesLeft(User $user): int
    {
        if ($this->wasUsed($user)) {
            return 0;
        }

        $used = (int) ReferralCode::query()->where('user_id', $user->id)->value('changes_used');

        return max(0, (int) config('referral.max_code_changes', 3) - $used);
    }

    /**
     * {@inheritDoc}
     */
    public function recordCommission(Order $order): ?ReferralCommission
    {
        $percent = (int) config('referral.commission_percent', 5);

        if ($order->status !== OrderStatus::Paid || $order->referrer_user_id === null || $percent <= 0 || $order->amount <= 0) {
            return null;
        }

        $referrer = User::query()->find($order->referrer_user_id);

        // Only Pro referrers earn: the commission is a Pro benefit (keputusan Farhan 2026-12-10).
        if (! $referrer instanceof User || $referrer->id === $order->user_id || ! $referrer->hasPro()) {
            return null;
        }

        $amount = intdiv($order->amount * $percent, 100);

        if ($amount <= 0) {
            return null;
        }

        try {
            return ReferralCommission::query()->firstOrCreate(['order_id' => $order->id], [
                'referrer_user_id' => $referrer->id,
                'order_amount' => $order->amount,
                'percent' => $percent,
                'amount' => $amount,
            ]);
        } catch (UniqueConstraintViolationException) {
            return ReferralCommission::query()->where('order_id', $order->id)->first();
        }
    }

    /**
     * {@inheritDoc}
     */
    public function earnings(User $user): array
    {
        $earned = (int) ReferralCommission::query()->where('referrer_user_id', $user->id)->sum('amount');
        $closings = ReferralCommission::query()->where('referrer_user_id', $user->id)->count();
        $paid = (int) ReferralPayout::query()->where('user_id', $user->id)->where('status', ReferralPayout::STATUS_PAID)->sum('amount');
        $pending = (int) ReferralPayout::query()->where('user_id', $user->id)->where('status', ReferralPayout::STATUS_PENDING)->sum('amount');

        return [
            'earned' => $earned,
            'paid' => $paid,
            'pending' => $pending,
            'available' => max(0, $earned - $paid - $pending),
            'closings' => $closings,
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function requestPayout(User $user, string $method, string $account_name, string $account_number): ReferralPayout
    {
        $methods = array_map('strval', (array) config('referral.payout_methods', []));
        $account_name = trim($account_name);
        $account_number = preg_replace('/[^0-9]/', '', $account_number) ?? '';

        if (! in_array($method, $methods, true)) {
            throw ValidationException::withMessages(['payout_method' => __('Pilih tujuan pencairan dulu.')]);
        }

        if (mb_strlen($account_name) < 3 || mb_strlen($account_name) > 100) {
            throw ValidationException::withMessages(['payout_name' => __('Tulis nama pemilik rekening atau akun, ya.')]);
        }

        if (strlen($account_number) < 6 || strlen($account_number) > 30) {
            throw ValidationException::withMessages(['payout_number' => __('Nomor rekening atau HP-nya belum benar.')]);
        }

        $payout = DB::transaction(function () use ($user, $method, $account_name, $account_number): ReferralPayout {
            // One request at a time per mentee; the user row lock keeps two clicks from asking twice.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            if (ReferralPayout::query()->where('user_id', $user->id)->where('status', ReferralPayout::STATUS_PENDING)->exists()) {
                throw ValidationException::withMessages(['payout_method' => __('Pencairanmu sebelumnya masih diproses tim.')]);
            }

            $available = $this->earnings($user)['available'];
            $min = (int) config('referral.payout_min', 100000);

            if ($available < $min) {
                throw ValidationException::withMessages(['payout_method' => __('Pencairan bisa mulai :min.', ['min' => 'Rp'.number_format($min, 0, ',', '.')])]);
            }

            return ReferralPayout::query()->create([
                'user_id' => $user->id,
                'amount' => $available,
                'method' => $method,
                'account_name' => $account_name,
                'account_number' => $account_number,
                'status' => ReferralPayout::STATUS_PENDING,
            ]);
        });

        $this->tellTeam($payout);

        return $payout;
    }

    /**
     * {@inheritDoc}
     */
    public function resolvePayout(ReferralPayout $payout, string $status, User $admin, ?string $note = null): ReferralPayout
    {
        if (! in_array($status, [ReferralPayout::STATUS_PAID, ReferralPayout::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages(['status' => __('Status tidak dikenal.')]);
        }

        return DB::transaction(function () use ($payout, $status, $admin, $note): ReferralPayout {
            $fresh = ReferralPayout::query()->whereKey($payout->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== ReferralPayout::STATUS_PENDING) {
                throw ValidationException::withMessages(['status' => __('Permintaan ini sudah diproses.')]);
            }

            $fresh->forceFill([
                'status' => $status,
                'admin_note' => $note !== null && trim($note) !== '' ? Str::limit(trim($note), 500, '') : null,
                'handled_by' => $admin->id,
                'handled_at' => now(),
            ])->save();

            return $fresh;
        });
    }

    /**
     * Whether a paid order already used the mentee's code (then the code is fixed for good).
     */
    private function wasUsed(User $user): bool
    {
        return Order::query()->where('referrer_user_id', $user->id)->where('status', OrderStatus::Paid)->exists();
    }

    /**
     * Email the money team (Super Admin, Co-Admin) about a new payout request. A mail failure never blocks the
     * request: it is reported, and the request still shows in Filament.
     */
    private function tellTeam(ReferralPayout $payout): void
    {
        try {
            $team = User::query()
                ->whereHas('roles', fn (Builder $roles): Builder => $roles->whereIn('name', [AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value]))
                ->get();

            foreach ($team as $member) {
                Mail::to($member)->queue(new ReferralPayoutRequestedMail($payout));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * A cute code from the first name (SINTAJUARA); later attempts add digits, the last falls back to random
     * characters without look-alikes.
     */
    private function generate(User $user, int $attempt = 0): string
    {
        $first = Str::upper(Str::ascii((string) (preg_split('/\s+/u', trim((string) $user->name))[0] ?? '')));
        $first = substr(preg_replace('/[^A-Z]/', '', $first) ?? '', 0, 9);
        $words = array_values(array_map('strval', (array) config('referral.cute_words', [])));

        if ($first !== '' && $words !== [] && $attempt < 4) {
            $word = $words[random_int(0, count($words) - 1)];
            $code = substr($first.$word, 0, (int) config('referral.code_max', 16));

            return $attempt === 0 ? $code : substr($code, 0, 14).random_int(10, 99);
        }

        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';

        for ($i = 0; $i < 7; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $code;
    }
}

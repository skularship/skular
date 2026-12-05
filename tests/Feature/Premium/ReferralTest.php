<?php

use App\Contracts\CheckoutServiceInterface;
use App\Contracts\ReferralServiceInterface;
use App\Enums\OrderStatus;
use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\User;
use App\Models\UserVoucher;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'pricing.enabled' => true,
        'services.midtrans.server_key' => 'SB-Mid-server-test',
        'services.midtrans.client_key' => 'SB-Mid-client-test',
    ]);

    Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-token'], 201)]);
});

test('every mentee gets one stable code', function () {
    $user = User::factory()->create();

    $first = app(ReferralServiceInterface::class)->codeFor($user);
    $second = app(ReferralServiceInterface::class)->codeFor($user);

    expect($first->code)->toHaveLength(7)->and($second->id)->toBe($first->id);
});

test('a friend gets 10 percent off the current price and the order remembers the owner', function () {
    $owner = User::factory()->create();
    $buyer = User::factory()->create();
    $code = app(ReferralServiceInterface::class)->codeFor($owner)->code;

    $order = app(CheckoutServiceInterface::class)->start($buyer, 'pro_12bln', strtolower($code));

    expect($order->amount)->toBe(225000)
        ->and($order->discount_amount)->toBe(25000)
        ->and($order->promo_code)->toBe($code)
        ->and($order->referrer_user_id)->toBe($owner->id);

    Http::assertSent(fn ($request) => ($request['transaction_details']['gross_amount'] ?? null) === 225000);
});

test('the same order is reused only with the same code', function () {
    $owner = User::factory()->create();
    $buyer = User::factory()->create();
    $code = app(ReferralServiceInterface::class)->codeFor($owner)->code;
    $checkout = app(CheckoutServiceInterface::class);

    $plain = $checkout->start($buyer, 'pro_12bln');
    $withCode = $checkout->start($buyer, 'pro_12bln', $code);

    expect($withCode->id)->not->toBe($plain->id)
        ->and($checkout->start($buyer, 'pro_12bln', $code)->id)->toBe($withCode->id);
});

test('an unknown code is refused', function () {
    expect(fn () => app(CheckoutServiceInterface::class)->start(User::factory()->create(), 'pro_12bln', 'SALAH12'))
        ->toThrow(PaymentException::class, 'tidak ditemukan');

    expect(Order::query()->count())->toBe(0);
});

test('your own code is refused', function () {
    $user = User::factory()->create();
    $code = app(ReferralServiceInterface::class)->codeFor($user)->code;

    expect(fn () => app(CheckoutServiceInterface::class)->start($user, 'pro_12bln', $code))
        ->toThrow(PaymentException::class, 'kodemu sendiri');

    expect(Order::query()->count())->toBe(0);
});

test('the monthly plan gets no referral discount', function () {
    $code = app(ReferralServiceInterface::class)->codeFor(User::factory()->create())->code;

    expect(fn () => app(CheckoutServiceInterface::class)->start(User::factory()->create(), 'pro_1bln', $code))
        ->toThrow(PaymentException::class, 'paket 12 bulan');

    expect(Order::query()->count())->toBe(0);
});

test('referral, voucher code and gacha stack, each on what is left', function () {
    $owner = User::factory()->create();
    $buyer = User::factory()->create();
    $code = app(ReferralServiceInterface::class)->codeFor($owner)->code;
    $voucher = UserVoucher::query()->create(['user_id' => $buyer->id, 'code' => 'HEMAT10', 'percent' => 10, 'source' => 'claim', 'expires_at' => now()->addDay()]);
    $boost = UserVoucher::query()->create(['user_id' => $buyer->id, 'code' => 'GACHA05', 'percent' => 5, 'source' => 'gacha', 'expires_at' => now()->addDay()]);

    $order = app(CheckoutServiceInterface::class)->start($buyer, 'pro_12bln', $code, voucher_id: $voucher->id, boost_id: $boost->id);

    // 250.000 - 25.000 (referral) = 225.000, - 22.500 (voucher) = 202.500, - 10.125 (gacha) = 192.375.
    expect($order->amount)->toBe(192375)
        ->and($order->discount_amount)->toBe(57625)
        ->and($order->referrer_user_id)->toBe($owner->id)
        ->and($order->user_voucher_id)->toBe($voucher->id)
        ->and($order->gacha_voucher_id)->toBe($boost->id);
});

test('an account can use a referral code only once', function () {
    $owner = User::factory()->create();
    $buyer = User::factory()->create();
    $code = app(ReferralServiceInterface::class)->codeFor($owner)->code;

    $order = app(CheckoutServiceInterface::class)->start($buyer, 'pro_12bln', $code);
    $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

    expect(fn () => app(CheckoutServiceInterface::class)->start($buyer, 'pro_12bln', $code))
        ->toThrow(PaymentException::class, 'sudah pernah');
});

test('the billing page shows the mentee own code', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('payment.index'))->assertOk()
        ->assertSee(app(ReferralServiceInterface::class)->codeFor($user)->code);
});

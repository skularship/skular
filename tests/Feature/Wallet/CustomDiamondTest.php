<?php

use App\Contracts\CheckoutServiceInterface;
use App\Contracts\CoinServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\ReferralServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Enums\OrderStatus;
use App\Exceptions\PaymentException;
use App\Livewire\Premium\Index;
use App\Models\Order;
use App\Models\PaymentEvent;
use App\Models\Product;
use App\Models\User;
use App\Models\UserVoucher;
use App\Services\PaymentWebhookService;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    config([
        'pricing.enabled' => true,
        'services.midtrans.server_key' => 'SB-Mid-server-test',
        'services.midtrans.client_key' => 'SB-Mid-client-test',
        'services.midtrans.is_production' => false,
    ]);

    Http::fake([
        'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-custom', 'redirect_url' => 'https://example.test'], 201),
    ]);
});

test('one Diamond costs the base rate and bigger amounts get the volume discount', function () {
    $pricing = app(PricingServiceInterface::class);

    expect($pricing->coinQuote(74))->toBe(['diamonds' => 74, 'price' => 5000, 'normal_price' => 5000, 'discount_percent' => 0])
        ->and($pricing->coinQuote(300)['discount_percent'])->toBe(5)
        ->and($pricing->coinQuote(1500)['discount_percent'])->toBe(15)
        ->and($pricing->coinQuote(3000)['discount_percent'])->toBe(20)
        ->and($pricing->coinQuote(3000)['price'])->toBeLessThan($pricing->coinQuote(3000)['normal_price'])
        ->and($pricing->coinQuote(73))->toBeNull()
        ->and($pricing->coinQuote(15001))->toBeNull();
});

test('a pack is never dearer than the same amount picked by hand', function () {
    $pricing = app(PricingServiceInterface::class);

    foreach ($pricing->coinPacks() as $pack) {
        expect($pricing->coinQuote((int) $pack->coin_amount)['price'])->toBeGreaterThanOrEqual($pack->price_normal);
    }

    expect($pricing->coinPacks()->pluck('code'))->not->toContain('diamond_custom');
});

test('a custom amount is priced by the server and credited once when paid', function () {
    $user = User::factory()->create();

    $order = app(CheckoutServiceInterface::class)->startCustomCoins($user, 1000);
    $quote = app(PricingServiceInterface::class)->coinQuote(1000);

    expect($order->amount)->toBe($quote['price'])
        ->and($order->coin_amount)->toBe(1000)
        ->and($order->product->code)->toBe('diamond_custom');

    Http::assertSent(fn ($request) => $request['transaction_details']['gross_amount'] === $quote['price']);

    $payload = ['order_id' => $order->order_id, 'gross_amount' => (string) $order->amount, 'transaction_status' => 'settlement'];
    app(PaymentWebhookService::class)->process(PaymentEvent::query()->create(['order_id' => $order->order_id, 'payload' => $payload]));
    app(PaymentWebhookService::class)->process(PaymentEvent::query()->create(['order_id' => $order->order_id, 'payload' => $payload]));

    expect(app(CoinServiceInterface::class)->balance($user))->toBe(1000)
        ->and($user->refresh()->hasPro())->toBeFalse();
});

test('amounts out of range or a switched off slider are refused', function () {
    $user = User::factory()->create();

    expect(fn () => app(CheckoutServiceInterface::class)->startCustomCoins($user, 10))->toThrow(PaymentException::class);

    config(['coins.custom.enabled' => false]);

    expect(fn () => app(CheckoutServiceInterface::class)->startCustomCoins($user, 500))->toThrow(PaymentException::class)
        ->and(Order::query()->count())->toBe(0);
});

test('the Toko slider opens Snap for the chosen amount and shows errors in the Diamond section', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('premium'))->assertOk()->assertSeeHtml('data-test="coin-custom"');

    Livewire::actingAs($user)->test(Index::class)
        ->call('buyCustomCoins', 500)
        ->assertDispatched('open-snap')
        ->call('buyCustomCoins', 5)
        ->assertSet('coin_error', 'Pilih jumlah Diamond antara 74 dan 15.000 ya.');

    expect(Order::query()->sole()->coin_amount)->toBe(500)
        ->and(Product::query()->where('code', 'diamond_custom')->value('is_active'))->toBeTrue();
});

test('a referral code and the Lucky Draw stack on Diamond, and the Diamond referral use is separate from Pro', function () {
    $owner = User::factory()->create();
    $buyer = User::factory()->create();
    $code = app(ReferralServiceInterface::class)->codeFor($owner)->code;
    $boost = UserVoucher::query()->create(['user_id' => $buyer->id, 'code' => 'GACHA10', 'percent' => 10, 'source' => 'd_gacha', 'expires_at' => now()->addDay()]);
    $price = app(PricingServiceInterface::class)->coinQuote(1000)['price'];

    $order = app(CheckoutServiceInterface::class)->startCustomCoins($buyer, 1000, true, $code, $boost->id);
    $after_referral = $price - (int) round($price * 10 / 100);

    expect($order->amount)->toBe($after_referral - intdiv($after_referral * 10, 100))
        ->and($order->referrer_user_id)->toBe($owner->id)
        ->and($order->gacha_voucher_id)->toBe($boost->id);

    $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

    // Diamond used its one referral; the 12-month plan still has its own.
    expect(fn () => app(CheckoutServiceInterface::class)->startCoins($buyer, app(PricingServiceInterface::class)->coinPacks()->first()->code, false, $code))
        ->toThrow(PaymentException::class, 'Kode referral untuk Diamond sudah pernah kamu pakai.');

    $quote = app(PricingServiceInterface::class)->quote('pro_12bln');
    expect(app(ReferralServiceInterface::class)->apply($buyer, $code, $quote)['discount'])->toBeGreaterThan(0);
});

test('the Pro and Diamond Lucky Draws are separate: own tickets and each win only discounts its own purchase', function () {
    config(['voucher.spins_per_day' => 1, 'voucher.spin_weights' => [10 => 1], 'voucher.diamond_spins_per_day' => 1, 'voucher.diamond_spin_weights' => [10 => 1]]);
    $buyer = User::factory()->create();
    $vouchers = app(VoucherServiceInterface::class);

    $pro_win = $vouchers->spin($buyer, 'tap')['voucher'];
    $diamond_win = $vouchers->spin($buyer, 'tap', VoucherServiceInterface::TARGET_DIAMOND)['voucher'];

    expect($vouchers->spinsLeft($buyer))->toBe(0)
        ->and($vouchers->spinsLeft($buyer, VoucherServiceInterface::TARGET_DIAMOND))->toBe(0)
        ->and($vouchers->bestBoost($buyer)?->id)->toBe($pro_win->id)
        ->and($vouchers->bestDiamondBoost($buyer)?->id)->toBe($diamond_win->id)
        ->and($vouchers->usable($buyer))->toBeEmpty();

    expect(fn () => $vouchers->forDiamondBoost($buyer, $pro_win->id))->toThrow(PaymentException::class)
        ->and(fn () => $vouchers->forBoost($buyer, $diamond_win->id))->toThrow(PaymentException::class);
});

<?php

use App\Contracts\CheckoutServiceInterface;
use App\Contracts\CoinServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Exceptions\PaymentException;
use App\Livewire\Premium\Index;
use App\Models\Order;
use App\Models\PaymentEvent;
use App\Models\Product;
use App\Models\User;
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

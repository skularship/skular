<?php

use App\Contracts\CheckoutServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Livewire\Wallet\Index;
use App\Livewire\Wallet\TopUpSheet;
use App\Models\User;
use App\Models\UserVoucher;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
 * Diamond top-up sheet (revisi 2026-12-06): a failed Diamond payment anywhere opens the sheet with a real,
 * time-limited discount on buying Diamond; the checkout prices it again on the server.
 */

beforeEach(function () {
    config([
        'pricing.enabled' => true,
        'coins.rescue' => ['enabled' => true, 'percent' => 20, 'valid_minutes' => 30, 'per_day' => 1],
        'services.midtrans.server_key' => 'SB-Mid-server-test',
        'services.midtrans.client_key' => 'SB-Mid-client-test',
        'services.midtrans.is_production' => false,
    ]);

    Http::fake([
        'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-topup', 'redirect_url' => 'https://example.test'], 201),
    ]);
});

test('a Diamond payment that fails for lack of balance tells the browser to open the sheet', function () {
    $mentee = User::factory()->create(['coin_balance' => 0]);

    Livewire::actingAs($mentee)->test(Index::class)
        ->call('redeem', (string) array_key_first((array) config('coins.shop')))
        ->assertDispatched('diamond-short');
});

test('the sheet offers one real rescue discount a day and the checkout uses it', function () {
    $mentee = User::factory()->create(['coin_balance' => 0]);

    Livewire::actingAs($mentee)->test(TopUpSheet::class)
        ->dispatch('diamond-short', need: 50)
        ->assertSet('open', true)
        ->assertSee('DISKON BESAR KHUSUS SEKARANG')
        ->assertSee('-20%')
        ->assertSee('Pergi ke Toko');

    $rescue = UserVoucher::query()->where('user_id', $mentee->id)->where('source', 'rescue')->sole();
    expect(app(VoucherServiceInterface::class)->diamondRescue($mentee)->id)->toBe($rescue->id);

    $pack = app(PricingServiceInterface::class)->coinPacks()->first();
    $order = app(CheckoutServiceInterface::class)->startCoins($mentee, $pack->code, true, null, $rescue->id);
    expect($order->amount)->toBe($pack->price_normal - intdiv($pack->price_normal * 20, 100));

    // Expired today: no second one until tomorrow.
    $rescue->update(['expires_at' => now()->subMinute()]);
    expect(app(VoucherServiceInterface::class)->diamondRescue($mentee))->toBeNull();
});

test('buying from the sheet opens Snap on the same page', function () {
    $mentee = User::factory()->create(['coin_balance' => 0]);
    $pack = app(PricingServiceInterface::class)->coinPacks()->first();

    Livewire::actingAs($mentee)->test(TopUpSheet::class)
        ->dispatch('diamond-short', need: 10)
        ->call('buy', $pack->code)
        ->assertDispatched('top-up-snap');
});

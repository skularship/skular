<?php

use App\Livewire\Premium\QuickCheckout;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserConsent;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    config([
        'pricing.enabled' => true,
        'services.midtrans.server_key' => 'SB-Mid-server-test',
        'services.midtrans.client_key' => 'SB-Mid-client-test',
    ]);

    Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-token'], 201)]);
});

test('a Pro cloud lock opens the checkout pop-up and pays on the same page', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(QuickCheckout::class)
        ->assertDontSee('data-test="quick-checkout-pay"', false)
        ->dispatch('pro-checkout')
        ->assertSet('open', true)
        ->assertSee('data-test="quick-plan-pro_12bln"', false)
        ->call('pick', 'pro_12bln')
        ->call('pay')
        ->assertDispatched('pro-snap');

    expect(Order::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and(UserConsent::query()->where('user_id', $user->id)->where('source', 'checkout')->exists())->toBeTrue();
});

test('the pop-up stays closed for Pro or while the shop is off', function () {
    $pro = User::factory()->create();
    Subscription::query()->create(['user_id' => $pro->id, 'plan' => 'pro_12bln', 'active_until' => now()->addMonth()]);

    Livewire::actingAs($pro)->test(QuickCheckout::class)->dispatch('pro-checkout')->assertSet('open', false);

    config(['pricing.enabled' => false]);
    Livewire::actingAs(User::factory()->create())->test(QuickCheckout::class)->dispatch('pro-checkout')->assertSet('open', false);
});

test('info locks hide more and system locks say the structure is only an example', function () {
    $info = Blade::render('<x-premium.cloud-lock type="info" title="Hasil"><p>contoh</p></x-premium.cloud-lock>');
    $system = Blade::render('<x-premium.cloud-lock title="Esai"><p>contoh</p></x-premium.cloud-lock>');

    expect($info)->toContain('data-lock-type="info"')->toContain('sk-prolock__fog')->not->toContain('pro-cloud-sample-note')
        ->and($system)->toContain('data-lock-type="system"')->toContain('pro-cloud-sample-note');
});

<?php

use App\Contracts\CoinServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PaymentEvent;
use App\Models\Product;
use App\Models\User;
use App\Services\PaymentWebhookService;

it('caps free arena coins per day and never lets the balance go below zero', function () {
    config(['coins.arena.daily_free_coins' => 30]);
    $user = User::factory()->create();

    $this->actingAs($user)->postJson(route('game.arena.earn'), ['amount' => 25])->assertOk()->assertJsonPath('coins', 25);
    $this->actingAs($user)->postJson(route('game.arena.earn'), ['amount' => 25])->assertOk()->assertJsonPath('added', 5)->assertJsonPath('coins', 30);
    $this->actingAs($user)->postJson(route('game.arena.spend'), ['amount' => 40])->assertStatus(422)->assertJsonPath('coins', 30);
    $this->actingAs($user)->postJson(route('game.arena.spend'), ['amount' => 10])->assertOk()->assertJsonPath('coins', 20);

    expect($user->refresh()->coin_balance)->toBe(20);
});

it('gives XP for a few arena matches a day, once per match', function () {
    config(['coins.arena.xp_matches_per_day' => 2, 'coins.arena.xp_per_match' => 10]);
    $user = User::factory()->create();

    $this->actingAs($user)->postJson(route('game.arena.match'), ['match_id' => 'a1'])->assertJsonPath('xp_added', 10);
    $this->actingAs($user)->postJson(route('game.arena.match'), ['match_id' => 'a1'])->assertJsonPath('xp_added', 0);
    $this->actingAs($user)->postJson(route('game.arena.match'), ['match_id' => 'a2'])->assertJsonPath('xp_added', 10);
    $this->actingAs($user)->postJson(route('game.arena.match'), ['match_id' => 'a3'])->assertJsonPath('xp_added', 0);
});

it('keeps coin packs out of the Pro plans and credits coins once when paid', function () {
    $pack = Product::query()->where('code', 'diamond_88')->firstOrFail();
    $user = User::factory()->create();

    expect(app(PricingServiceInterface::class)->quotes()->keys()->all())->not->toContain('diamond_88');

    $order = Order::query()->create([
        'order_id' => 'SKL-TEST-KOIN',
        'user_id' => $user->id,
        'product_id' => $pack->id,
        'amount' => $pack->price_normal,
        'discount_amount' => 0,
        'status' => OrderStatus::Pending,
    ]);

    $payload = ['order_id' => $order->order_id, 'gross_amount' => (string) $pack->price_normal, 'transaction_status' => 'settlement'];
    app(PaymentWebhookService::class)->process(PaymentEvent::query()->create(['order_id' => $order->order_id, 'payload' => $payload]));
    app(PaymentWebhookService::class)->process(PaymentEvent::query()->create(['order_id' => $order->order_id, 'payload' => $payload]));

    expect(app(CoinServiceInterface::class)->balance($user))->toBe(146)
        ->and($user->refresh()->hasPro())->toBeFalse();
});

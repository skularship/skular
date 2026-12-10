<?php

use App\Contracts\CoinServiceInterface;
use App\Contracts\DiamondShopServiceInterface;
use App\Contracts\JourneyAiServiceInterface;
use App\Contracts\MatchFeedbackServiceInterface;
use App\Contracts\MissionServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Livewire\Wallet\Badge;
use App\Livewire\Wallet\Index;
use App\Models\CoinTransaction;
use App\Models\DiamondRedemption;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\ShopStock;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->mentee = User::factory()->create();
    $this->missions = app(MissionServiceInterface::class);
});

test('the wallet badge shows Diamond, never EXP, on every mentee page', function () {
    app(CoinServiceInterface::class)->credit($this->mentee, 37, 'admin');
    app(XpServiceInterface::class)->award($this->mentee, 'answer:x', 20);

    $this->actingAs($this->mentee)->get(route('dashboard'))
        ->assertOk()
        ->assertSeeHtml('data-test="wallet-badge"')
        ->assertSeeHtml('data-test="wallet-diamonds">37<')
        ->assertDontSeeHtml('data-test="wallet-xp"');
});

test('missions and the ways to earn Diamond are one clickable list', function () {
    // Revisi 2026-12-09 (Farhan): one list, every row leads to where the Diamond is earned.
    Livewire::actingAs($this->mentee)->test(Badge::class)
        ->call('open')
        ->assertSeeHtml('data-test="earn-ways"')
        ->assertSeeHtml('data-test="mission-langkah"')
        ->assertSeeHtml('href="/profiling"')
        ->assertDontSee('EXP');
});

test('a mission is claimable only after the action and pays XP once', function () {
    expect(collect($this->missions->missions($this->mentee))->firstWhere('key', 'langkah')['done'])->toBeFalse();

    expect(fn () => $this->missions->claim($this->mentee, 'langkah'))->toThrow(ValidationException::class);

    app(XpServiceInterface::class)->award($this->mentee, 'experience:1:info', 5);

    $first = $this->missions->claim($this->mentee, 'langkah');
    $second = $this->missions->claim($this->mentee, 'langkah');

    expect($first['xp'])->toBe((int) config('coins.missions.langkah.xp'))
        ->and($second)->toBe(['xp' => 0, 'diamonds' => 0, 'bonus' => 0]);
});

test('claiming every mission of the day always gives a small Diamond bonus, once', function () {
    config(['coins.mission_diamond.chance' => 0, 'coins.all_missions_bonus' => ['min' => 2, 'max' => 2]]);

    app(XpServiceInterface::class)->award($this->mentee, 'answer:a', 10);
    $this->missions->record($this->mentee, 'game');
    $this->missions->record($this->mentee, 'browse');

    $this->missions->claim($this->mentee, 'langkah');
    $this->missions->claim($this->mentee, 'main');
    $last = $this->missions->claim($this->mentee, 'pilihanku');

    expect($last['bonus'])->toBe(2)
        ->and(app(CoinServiceInterface::class)->balance($this->mentee))->toBe(2)
        ->and(CoinTransaction::query()->where('reference', 'mission:all:'.now()->toDateString())->count())->toBe(1);
});

test('browser reports are capped per day and unknown kinds give nothing', function () {
    config(['coins.xp.game_rounds_per_day' => 2, 'coins.xp.game_round' => 5]);

    $added = collect(range(1, 4))->map(fn () => $this->missions->record($this->mentee, 'game'))->all();

    expect($added)->toBe([5, 5, 0, 0])
        ->and($this->missions->record($this->mentee, 'browse'))->toBe((int) config('coins.xp.browse'))
        ->and($this->missions->record($this->mentee, 'browse'))->toBe(0)
        ->and($this->missions->record($this->mentee, 'hack'))->toBe(0);
});

test('the badge claims a mission from its panel', function () {
    app(XpServiceInterface::class)->award($this->mentee, 'answer:b', 10);

    Livewire::actingAs($this->mentee)->test(Badge::class)
        ->call('open')
        ->assertSeeHtml('data-test="mission-claim-langkah"')
        ->call('claim', 'langkah')
        ->assertDispatched('small-win');

    expect(collect($this->missions->missions($this->mentee))->firstWhere('key', 'langkah')['claimed'])->toBeTrue();
});

test('the Diamond shop spends Diamond, adds AI help for today, and refuses without enough Diamond', function () {
    // Pro-price assertions; the non-Pro 2x is covered in TryoutPagesTest.
    config(['coins.non_pro_multiplier' => 1]);
    $cost = (int) config('coins.shop.ai_boost.cost');
    $before = app(JourneyAiServiceInterface::class)->remaining($this->mentee);

    Livewire::actingAs($this->mentee)->test(Index::class)
        ->call('redeem', 'ai_boost')
        ->assertDispatched('toast', variant: 'warning');

    expect(DiamondRedemption::query()->count())->toBe(0);

    app(CoinServiceInterface::class)->credit($this->mentee, $cost + 3, 'admin');

    Livewire::actingAs($this->mentee)->test(Index::class)->call('redeem', 'ai_boost');

    expect(app(CoinServiceInterface::class)->balance($this->mentee))->toBe(3)
        ->and(app(JourneyAiServiceInterface::class)->remaining($this->mentee))->toBe($before + (int) config('coins.shop.ai_boost.amount'))
        ->and(DiamondRedemption::query()->sole()->status)->toBe(DiamondRedemption::STATUS_DONE);
});

test('a coaching request stays pending for the team', function () {
    ShopStock::query()->where('item', 'coaching')->update(['is_open' => true, 'stock' => null]);
    // Pro-price assertions; the non-Pro 2x is covered in TryoutPagesTest.
    config(['coins.non_pro_multiplier' => 1]);
    app(CoinServiceInterface::class)->credit($this->mentee, 5000, 'admin');

    Livewire::actingAs($this->mentee)->test(Index::class)->call('redeem', 'coaching')->assertDispatched('celebrate');

    expect(DiamondRedemption::query()->sole()->status)->toBe(DiamondRedemption::STATUS_PENDING)
        ->and(app(CoinServiceInterface::class)->balance($this->mentee))->toBe(5000 - (int) config('coins.shop.coaching.cost'));
});

test('Diamond packs never show a rupiah rate per Diamond', function () {
    config(['pricing.enabled' => true]);

    expect(app(PricingServiceInterface::class)->coinPacks()->pluck('code')->all())
        ->toBe(['diamond_74', 'diamond_88', 'diamond_222', 'diamond_238', 'diamond_498', 'diamond_1088']);

    $this->actingAs($this->mentee)->get(route('premium'))
        ->assertOk()
        ->assertSee('Isi Diamond')
        ->assertDontSee('1 Koin')
        ->assertDontSee('1 Diamond =')
        ->assertDontSee('bonus');

    $this->actingAs($this->mentee)->get(route('diamond.index'))->assertOk()->assertSee('Tukar Diamond');
});

test('the team can give a mission a sure Diamond reward and it shows in the ways to earn Diamond', function () {
    config(['coins.missions.langkah.diamond' => 4, 'coins.mission_diamond.chance' => 0, 'coins.all_missions_bonus' => ['min' => 0, 'max' => 0]]);
    app(XpServiceInterface::class)->award($this->mentee, 'experience:1:info', 5);

    $result = $this->missions->claim($this->mentee, 'langkah');

    expect($result['diamonds'])->toBe(4)
        ->and($this->mentee->fresh()->coin_balance)->toBe(4)
        ->and(collect($this->missions->diamondWays())->pluck('reward'))->toContain('+4 Diamond');
});

test('private event and coaching are locked and cannot be bought', function () {
    $user = User::factory()->create(['coin_balance' => 5000]);

    expect(fn () => app(DiamondShopServiceInterface::class)->redeem($user, 'coaching'))->toThrow(ValidationException::class, 'Segera hadir')
        ->and(fn () => app(DiamondShopServiceInterface::class)->redeem($user, 'private_event'))->toThrow(ValidationException::class);
    expect($user->fresh()->coin_balance)->toBe(5000);
});

test('rating the AI recommendation earns 1 Diamond once per rated place', function () {
    // Keputusan Farhan 2026-12-09: every feedback about our AI earns 1 Diamond.
    $ratings = app(MatchFeedbackServiceInterface::class);
    $before = (int) $this->mentee->fresh()->coin_balance;

    $ratings->rate($this->mentee, 'rekomendasi', 4);
    $ratings->rate($this->mentee, 'rekomendasi', 2);

    expect((int) $this->mentee->fresh()->coin_balance)->toBe($before + 1)
        ->and(app(VoucherServiceInterface::class)->effortScore($this->mentee))->toBe(0);
});

test('an open paid-event stock takes one seat per redemption and registers the mentee', function () {
    // Keputusan Farhan 2026-12-09: event berbayar & coaching are sold with a limited stock set in the admin.
    config(['coins.non_pro_multiplier' => 1]);
    $event = Event::factory()->create();
    ShopStock::query()->where('item', 'private_event')->update(['is_open' => true, 'stock' => 1, 'event_id' => $event->id]);
    $first = User::factory()->create(['coin_balance' => 5000]);
    $second = User::factory()->create(['coin_balance' => 5000]);
    $shop = app(DiamondShopServiceInterface::class);

    $shop->redeem($first, 'private_event');

    expect(ShopStock::query()->where('item', 'private_event')->value('stock'))->toBe(0)
        ->and(EventRegistration::query()->where('event_id', $event->id)->where('user_id', $first->id)->exists())->toBeTrue()
        ->and(collect($shop->items())->firstWhere('key', 'private_event')['sold_out'])->toBeTrue()
        ->and(fn () => $shop->redeem($second, 'private_event'))->toThrow(ValidationException::class, 'habis');

    expect($second->fresh()->coin_balance)->toBe(5000);
});

test('the Diamond shop shows the seats left', function () {
    ShopStock::query()->where('item', 'coaching')->update(['is_open' => true, 'stock' => 3]);

    Livewire::actingAs($this->mentee)->test(Index::class)
        ->assertSeeHtml('data-test="shop-stock-coaching"')
        ->assertSee('3');
});

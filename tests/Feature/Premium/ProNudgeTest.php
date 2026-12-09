<?php

/**
 * Pro nudge and running promos (revisi 2026-12-07): personal discount codes for non-Pro mentees, drawn on the server,
 * at most one per interval and a few a day; the promo slides only make true claims.
 */

use App\Contracts\CoinServiceInterface;
use App\Contracts\PromoBannerServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Livewire\Notifications\ProNudge;
use App\Livewire\Premium\Index;
use App\Models\Subscription;
use App\Models\Tryout;
use App\Models\User;
use App\Models\UserVoucher;
use Illuminate\Support\Facades\Date;
use Livewire\Livewire;

beforeEach(function (): void {
    config(['pricing.enabled' => true, 'voucher.nudge.per_day' => 2]);
    $this->mentee = User::factory()->profiled()->create();
});

it('gives a personal code once per interval and a few a day', function (): void {
    $vouchers = app(VoucherServiceInterface::class);

    $first = $vouchers->nudge($this->mentee, 'timer');
    expect($first['fresh'])->toBeTrue()
        ->and($first['voucher']->source)->toBe('nudge')
        ->and($first['voucher']->percent)->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(15);

    $again = $vouchers->nudge($this->mentee, 'timer');
    expect($again['fresh'])->toBeFalse();

    Date::setTestNow(now()->addMinutes(8));
    expect($vouchers->nudge($this->mentee, 'timer')['fresh'])->toBeTrue();

    Date::setTestNow(now()->addMinutes(8));
    expect($vouchers->nudge($this->mentee, 'step')['fresh'])->toBeFalse()
        ->and(UserVoucher::query()->where('user_id', $this->mentee->id)->where('source', 'nudge')->count())->toBe(2);
});

it('never nudges a Pro account or while premium is off', function (): void {
    Subscription::query()->create(['user_id' => $this->mentee->id, 'plan' => 'pro_1bln', 'active_until' => now()->addMonth()]);
    expect(app(VoucherServiceInterface::class)->nudge($this->mentee->fresh(), 'timer'))->toBeNull();

    config(['pricing.enabled' => false]);
    expect(app(VoucherServiceInterface::class)->nudge(User::factory()->profiled()->create(), 'step'))->toBeNull();
});

it('shows the code in the pop-up and lets the mentee close it', function (): void {
    Livewire::actingAs($this->mentee)
        ->test(ProNudge::class)
        ->call('nudge', 'step')
        ->assertSeeHtml('data-test="pro-nudge-card"')
        ->assertSee(UserVoucher::query()->where('user_id', $this->mentee->id)->value('code'))
        ->call('dismiss')
        ->assertDontSeeHtml('data-test="pro-nudge-card"');
});

it('stays quiet on first-time profiling', function (): void {
    $this->actingAs($this->mentee)->get(route('profiling'))->assertOk()->assertDontSeeHtml('skular.nudge.last');
    $this->actingAs($this->mentee)->get(route('dashboard'))->assertOk()->assertSeeHtml('skular.nudge.last');
});

it('builds promo slides with the gacha offer only for non-Pro mentees', function (): void {
    $kinds = fn (User $user): array => array_column(app(PromoBannerServiceInterface::class)->slides($user), 'kind');

    expect($kinds($this->mentee))->toContain('gacha')->toContain('arena');

    Subscription::query()->create(['user_id' => $this->mentee->id, 'plan' => 'pro_1bln', 'active_until' => now()->addMonth()]);
    expect($kinds($this->mentee->fresh()))->not->toContain('gacha')->toContain('arena');
});

it('mixes the promo slides: Try Out, Tes IQ, Pilihanku and the quiz game, Diamond only with a balance', function (): void {
    Tryout::factory()->withIeltsSections()->create();
    $kinds = fn (User $user): array => array_column(app(PromoBannerServiceInterface::class)->slides($user), 'kind');

    expect($kinds($this->mentee))->toContain('tryout', 'iq', 'beasiswa', 'kuis')->not->toContain('diamond');

    $this->mentee->forceFill(['coin_balance' => 40])->save();

    expect($kinds($this->mentee->fresh()))->toContain('diamond');
});

test('tapping the code info in Toko brings one surprise voucher, once per account', function () {
    Livewire::actingAs($this->mentee)->test(Index::class)
        ->call('surpriseVoucher')
        ->assertDispatched('voucher-arrived');

    Livewire::actingAs($this->mentee)->test(Index::class)
        ->call('surpriseVoucher')
        ->assertNotDispatched('voucher-arrived');

    expect(UserVoucher::query()->where('user_id', $this->mentee->id)->where('source', 'surprise')->count())->toBe(1);
});

it('gives a bigger code to a mentee who put in more effort', function (): void {
    // Keputusan Farhan 2026-12-09: the percent follows effort, not luck.
    config(['voucher.nudge.effort_tiers' => [[0, 5, 6], [2, 14, 15]]]);
    $vouchers = app(VoucherServiceInterface::class);

    expect($vouchers->nudge($this->mentee, 'timer')['voucher']->percent)->toBeLessThanOrEqual(6);

    $busy = User::factory()->profiled()->create();
    app(CoinServiceInterface::class)->credit($busy, 5, 'effort', 'effort:test:1');
    app(CoinServiceInterface::class)->credit($busy, 5, 'effort', 'effort:test:2');

    expect($vouchers->effortScore($busy))->toBe(2)
        ->and($vouchers->nudge($busy, 'timer')['voucher']->percent)->toBeGreaterThanOrEqual(14);
});

it('never gives a zonk on the Lucky Draw, even with a 0% weight left in the settings', function (): void {
    config(['voucher.spins_per_day' => 5, 'voucher.spin_weights' => [0 => 1000, 7 => 1]]);
    $vouchers = app(VoucherServiceInterface::class);

    foreach (range(1, 5) as $ignored) {
        expect($vouchers->spin($this->mentee, 'gacha')['voucher']?->percent)->toBe(7);
    }
});

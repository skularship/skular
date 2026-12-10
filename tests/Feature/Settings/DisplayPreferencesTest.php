<?php

use App\Contracts\PromoBannerServiceInterface;
use App\Enums\ProductTour;
use App\Livewire\Notifications\ProNudge;
use App\Livewire\Onboarding\ProductTour as ProductTourComponent;
use App\Livewire\Settings\DisplayPreferences;
use App\Models\User;
use App\Services\ProductTourService;
use Livewire\Livewire;

beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create();
});

test('the text size slider is in Pengaturan and Profil Diri and lands on the html tag', function () {
    $this->actingAs($this->mentee)->get(route('settings.hub'))->assertOk()->assertSeeHtml('data-test="density-slider"')->assertSeeHtml('data-density="auto"');
    $this->actingAs($this->mentee)->get(route('profiling'))->assertOk()->assertSeeHtml('data-test="density-slider"');

    Livewire::actingAs($this->mentee)->test(DisplayPreferences::class)->set('density', 'large');

    expect($this->mentee->fresh()->ui_density)->toBe('large');

    $this->actingAs($this->mentee->fresh())->get(route('dashboard'))->assertSeeHtml('data-density="large"');
});

test('a mentee who never picked a size starts on auto (small on phones) until they pick Sedang', function () {
    $this->actingAs($this->mentee)->get(route('dashboard'))->assertSeeHtml('data-density="auto"');

    Livewire::actingAs($this->mentee)->test(DisplayPreferences::class)->set('density', 'normal');

    $this->actingAs($this->mentee->fresh())->get(route('dashboard'))->assertSeeHtml('data-density="normal"');
});

test('an unknown size falls back to normal', function () {
    Livewire::actingAs($this->mentee)->test(DisplayPreferences::class)->set('density', 'raksasa')->assertSet('density', 'normal');

    expect($this->mentee->fresh()->ui_density)->toBe('normal');
});

test('tours open by default and stay closed once switched off', function () {
    $tours = app(ProductTourService::class);

    expect($tours->shouldAutoStart($this->mentee->fresh(), ProductTour::Dashboard))->toBeTrue();

    Livewire::actingAs($this->mentee)->test(DisplayPreferences::class)->set('tours_enabled', false);

    expect($tours->shouldAutoStart($this->mentee->fresh(), ProductTour::Dashboard))->toBeFalse();

    Livewire::actingAs($this->mentee)->test(DisplayPreferences::class)->set('tours_enabled', true);

    expect($tours->shouldAutoStart($this->mentee->fresh(), ProductTour::Dashboard))->toBeTrue();
});

test('the small switch on the tour card turns automatic tours off', function () {
    Livewire::actingAs($this->mentee)
        ->test(ProductTourComponent::class, ['tour' => 'dashboard'])
        ->assertSeeHtml('data-test="tour-auto-toggle"')
        ->call('disableTours');

    expect($this->mentee->fresh()->tours_enabled)->toBeFalse();
});

test('the promo banner switch in Pengaturan hides every promo slide and the Pro offer', function () {
    config(['pricing.enabled' => true]);
    $promos = app(PromoBannerServiceInterface::class);

    expect($promos->slides($this->mentee))->not->toBeEmpty();

    $this->actingAs($this->mentee)->get(route('settings.hub'))->assertOk()->assertSeeHtml('data-test="promo-banner-toggle"');

    Livewire::actingAs($this->mentee)->test(DisplayPreferences::class)
        ->set('promo_banner_enabled', false)
        ->assertDispatched('promo-banner-toggled');

    $mentee = $this->mentee->fresh();

    expect($mentee->promo_banner_enabled)->toBeFalse()
        ->and($promos->slides($mentee))->toBe([]);

    Livewire::actingAs($mentee)->test(ProNudge::class)->assertViewHas('active', false);
});

test('step pages mark themselves so the promo banners step aside, other pages keep them', function () {
    // Keputusan Farhan 2026-12-08: on Daftar, Kenali Diri and Jalur a mentee only sees the steps, Pro and Diamond.
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))->assertOk()->assertSee('data-step-page', false);
    $this->get(route('scholarships.index'))->assertOk()->assertDontSee('data-step-page', false);
});

<?php

use App\Contracts\ProductTourServiceInterface;
use App\Livewire\Onboarding\Welcome;
use App\Models\User;
use Livewire\Livewire;

/**
 * "Welcome to Skular" (keputusan Farhan 2026-12-08): a new account sees the short three-screen onboarding once,
 * and never again after finishing or skipping it, or once profiling is done.
 */
test('a new account sees the welcome until it is finished', function () {
    $mentee = User::factory()->create();

    $this->actingAs($mentee)->get(route('profiling'))
        ->assertOk()
        ->assertSeeHtml('data-test="welcome-onboarding"')
        ->assertSee('Cara daftar beasiswa pakai Skular');

    Livewire::actingAs($mentee)->test(Welcome::class)->call('done');

    expect(app(ProductTourServiceInterface::class)->shouldWelcome($mentee->fresh()))->toBeFalse();
    $this->actingAs($mentee->fresh())->get(route('profiling'))->assertDontSeeHtml('data-test="welcome-onboarding"');
});

test('a profiled mentee never sees the welcome', function () {
    $this->actingAs(User::factory()->profiled()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSeeHtml('data-test="welcome-onboarding"');
});

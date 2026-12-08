<?php

use App\Contracts\CoinServiceInterface;
use App\Livewire\Track\Berkas;
use App\Livewire\Track\Essay;
use App\Livewire\Track\UnlockApplication;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Livewire\Livewire;

/**
 * Esai and Checklist Berkas are Pro, or Diamond for one scholarship (revisi 2026-12-06 malam): the lock always
 * offers both solutions, the unlock opens only that application, and a short balance opens the top-up sheet.
 */
beforeEach(function () {
    // The locks only exist while the Toko is on; with it off everything is open (ApplicationAccessService::can()).
    config(['pricing.enabled' => true]);
});

test('a non-Pro mentee sees both locks with the two solutions', function () {
    $application = ScholarshipApplication::factory()->create();
    $this->actingAs($application->user);

    Livewire::test(Essay::class, ['application' => $application])->assertSee('Buka beasiswa ini saja')->assertSee('3.000');
    // 2 halaman (2026-12-08): the berkas list and ticks are free (AGENTS rule 17); samples and format are the lock.
    $application->checklistItems()->create(['label' => 'KTP', 'is_done' => false, 'position' => 1]);
    Livewire::test(Berkas::class, ['application' => $application])->assertSee('KTP')->assertSee('Contoh & format tiap berkas ada di Pro')->assertSee('Buka beasiswa ini saja');
});

test('3000 Diamond opens only that scholarship', function () {
    $user = User::factory()->create();
    [$one, $two] = ScholarshipApplication::factory()->count(2)->for($user)->create();
    app(CoinServiceInterface::class)->credit($user, 3000, 'admin', 'test:seed');
    $this->actingAs($user);

    Livewire::test(UnlockApplication::class, ['application' => $one, 'return_url' => route('jalur.esai', $one)])
        ->call('unlockApplication')->assertRedirect(route('jalur.esai', $one));

    expect(app(CoinServiceInterface::class)->balance($user->fresh()))->toBe(0);
    Livewire::test(Essay::class, ['application' => $one])->assertSet('pro_locked', false);
    Livewire::test(Essay::class, ['application' => $two])->assertSet('pro_locked', true);
    $one->checklistItems()->create(['label' => 'KTP', 'is_done' => false, 'position' => 1]);
    Livewire::test(Berkas::class, ['application' => $one])->assertDontSee('Contoh & format tiap berkas ada di Pro');
});

test('with the Toko off the essay and berkas tools are open for everyone', function () {
    config(['pricing.enabled' => false]);
    $application = ScholarshipApplication::factory()->create();
    $this->actingAs($application->user);

    Livewire::test(Essay::class, ['application' => $application])->assertSet('pro_locked', false);
    $application->checklistItems()->create(['label' => 'KTP', 'is_done' => false, 'position' => 1]);
    Livewire::test(Berkas::class, ['application' => $application])->assertDontSee('Contoh & format tiap berkas ada di Pro');
});

test('a short balance refuses the unlock and opens the top-up sheet', function () {
    $application = ScholarshipApplication::factory()->create();
    $this->actingAs($application->user);

    Livewire::test(UnlockApplication::class, ['application' => $application, 'return_url' => '/'])
        ->call('unlockApplication')->assertHasErrors('unlock')->assertDispatched('diamond-short');
});

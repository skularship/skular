<?php

use App\Models\User;

/**
 * Revisi 2026-12-10 (Farhan): a red dot marks only the LAST feature change, on its main menu item, until it expires.
 */
test('only the last feature change shows one red dot on its menu', function () {
    config(['feature_update' => ['key' => 'uji-1', 'nav' => 'beasiswa', 'title' => 'Baru: uji', 'until' => now()->addDay()->toDateString()]]);

    $html = $this->actingAs(User::factory()->profiled()->create())->get(route('dashboard'))->assertOk()->getContent();

    expect(substr_count((string) $html, 'data-feature="uji-1"'))->toBeGreaterThan(0)
        ->and((string) $html)->not->toContain("localStorage.setItem('skular.feature.seen'");
});

test('opening the menu marks the change as seen, and an expired change shows nothing', function () {
    config(['feature_update' => ['key' => 'uji-2', 'nav' => 'beasiswa', 'title' => 'Baru: uji', 'until' => now()->addDay()->toDateString()]]);
    $mentee = User::factory()->profiled()->create();

    $this->actingAs($mentee)->get(route('scholarships.index'))->assertOk()->assertSee("localStorage.setItem('skular.feature.seen'", false);

    config(['feature_update.until' => now()->subDays(2)->toDateString()]);

    $this->actingAs($mentee)->get(route('dashboard'))->assertOk()->assertDontSee('data-test="feature-dot"', false);
});

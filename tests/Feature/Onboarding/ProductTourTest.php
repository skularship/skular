<?php

use App\Contracts\ProductTourServiceInterface;
use App\Enums\ProductTour;
use App\Livewire\Onboarding\Guide;
use App\Livewire\Onboarding\ProductTour as ProductTourComponent;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create();
});

test('every tour has steps with a title and a body', function (ProductTour $tour) {
    $steps = app(ProductTourServiceInterface::class)->steps($tour);

    expect($steps)->not->toBeEmpty();

    foreach ($steps as $step) {
        expect(trim($step->title))->not->toBe('')
            ->and(trim($step->body))->not->toBe('');
    }
})->with(ProductTour::cases());

test('the module tour quotes the configured AI Mentor quota and never promises a numeric score', function () {
    config(['ai.module_chat.limit' => 7]);

    $copy = collect(app(ProductTourServiceInterface::class)->steps(ProductTour::Module))
        ->map(fn ($step): string => $step->body)
        ->implode(' ');

    expect($copy)->toContain('maksimal 7 pertanyaan per modul')
        ->toContain('label')
        ->not->toContain('skor');
});

test('a tour opens by itself until the mentee finishes it', function () {
    ScholarshipApplication::factory()->for($this->mentee)->create();

    $component = Livewire::actingAs($this->mentee)
        ->test(ProductTourComponent::class, ['tour' => ProductTour::Dashboard->value])
        ->assertViewHas('auto_start', true)
        ->assertSeeHtml('data-tour-overlay="dashboard"');

    $component->call('complete');

    $this->mentee->refresh();

    expect($this->mentee->onboarding_tours)->toHaveKey('dashboard')
        ->and(app(ProductTourServiceInterface::class)->shouldAutoStart($this->mentee, ProductTour::Dashboard))->toBeFalse()
        // Other tours are unaffected.
        ->and(app(ProductTourServiceInterface::class)->shouldAutoStart($this->mentee, ProductTour::Roadmap))->toBeTrue();

    Livewire::actingAs($this->mentee)
        ->test(ProductTourComponent::class, ['tour' => ProductTour::Dashboard->value])
        ->assertViewHas('auto_start', false);
});

test('the tour key cannot be swapped from the browser', function () {
    Livewire::actingAs($this->mentee)
        ->test(ProductTourComponent::class, ['tour' => ProductTour::Dashboard->value])
        ->set('tour', ProductTour::Roadmap->value);
})->throws(CannotUpdateLockedPropertyException::class);

test('each journey page embeds its tour', function (string $route, string $tour) {
    $this->actingAs($this->mentee)
        ->get(route($route))
        ->assertOk()
        ->assertSee('data-tour-overlay="'.$tour.'"', false);
})->with([
    'profiling' => ['profiling', 'profiling'],
    'scholarships' => ['scholarships.index', 'scholarships'],
    'dashboard' => ['dashboard', 'dashboard'],
    'tracker' => ['scholarships.tracker', 'tracker'],
    'kenali diri' => ['journey.index', 'kenali_diri'],
]);

test('the sidebar navigation is a tour target and links to the three main menus', function () {
    $this->actingAs($this->mentee)
        ->get(route('dashboard'))
        ->assertSee('data-tour="main-nav"', false)
        ->assertSee(route('scholarships.index'))
        ->assertSee(route('settings.hub'));
});

test('the settings hub links to the guide', function () {
    $this->actingAs($this->mentee)
        ->get(route('settings.hub'))
        ->assertOk()
        ->assertSee(route('guide.index'));
});

test('the landing page has no tour (revisi 2026-12-06 malam)', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('data-tour-overlay="landing"', false);
});

test('guests are redirected from the guide to the login page', function () {
    $this->get(route('guide.index'))->assertRedirect(route('login'));
});

test('the guide lists every stage of the journey in order', function () {
    $this->actingAs($this->mentee)
        ->get(route('guide.index'))
        ->assertOk()
        ->assertSeeInOrder(array_map(
            fn (ProductTour $tour): string => $tour->label(),
            array_values(array_filter(ProductTour::cases(), fn (ProductTour $tour): bool => ! in_array($tour, [ProductTour::Roadmap, ProductTour::Module, ProductTour::Recommendation, ProductTour::Pro], true))),
        ))
        ->assertDontSee(ProductTour::Roadmap->label())
        ->assertDontSee(ProductTour::Recommendation->label())
        ->assertSee('Hal penting yang perlu kamu tahu');
});

test('replaying a tour forgets it and opens its page', function () {
    $service = app(ProductTourServiceInterface::class);
    $service->markCompleted($this->mentee, ProductTour::KenaliDiri);

    Livewire::actingAs($this->mentee)
        ->test(Guide::class)
        ->assertSee('Tur sudah dilihat')
        ->call('replay', ProductTour::KenaliDiri->value)
        ->assertRedirect(route('journey.index', ['tour' => 'kenali_diri']));

    expect($service->isCompleted($this->mentee->refresh(), ProductTour::KenaliDiri))->toBeFalse();
});

test('replaying a retired module tour goes back to Daftar', function () {
    app(ProductTourServiceInterface::class)->markCompleted($this->mentee, ProductTour::Module);

    Livewire::actingAs($this->mentee)
        ->test(Guide::class)
        ->call('replay', ProductTour::Module->value)
        ->assertRedirect(route('dashboard'));

    expect($this->mentee->refresh()->onboarding_tours)->toBeNull();
});

test('an unknown tour key is ignored by the guide', function () {
    Livewire::actingAs($this->mentee)
        ->test(Guide::class)
        ->call('replay', 'admin')
        ->assertNoRedirect();
});

test('automatic tours wait until the page shows what they explain', function () {
    $newcomer = User::factory()->create();

    Livewire::actingAs($newcomer)
        ->test(ProductTourComponent::class, ['tour' => ProductTour::Profiling->value])
        ->assertViewHas('auto_start', false);
    Livewire::actingAs($this->mentee)
        ->test(ProductTourComponent::class, ['tour' => ProductTour::Dashboard->value])
        ->assertViewHas('auto_start', false);

    ScholarshipApplication::factory()->for($this->mentee)->create();

    Livewire::actingAs($this->mentee)
        ->test(ProductTourComponent::class, ['tour' => ProductTour::Dashboard->value])
        ->assertViewHas('auto_start', true);
    Livewire::actingAs($this->mentee)
        ->test(ProductTourComponent::class, ['tour' => ProductTour::Profiling->value])
        ->assertViewHas('auto_start', true);
});

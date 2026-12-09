<?php

use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Livewire\Scholarships\Index;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use App\Services\ScholarshipApplicationService;
use Livewire\Livewire;

beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create([
        'level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
    ]);

    $this->service = app(ScholarshipApplicationServiceInterface::class);
});

/**
 * Create an open, matchable scholarship for the profiled mentee.
 */
function openScholarship(string $name, ?string $closing = null): Scholarship
{
    return Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create([
        'scholarship_name' => $name,
        'scope' => LocationScope::DalamNegeri,
        'closing_date' => $closing ?? now()->addDays(30)->toDateString(),
    ]);
}

test('a mentee may select up to the plan cap', function () {
    $max = $this->service->maxSelections($this->mentee);
    $ids = collect(range(1, $max + 1))->map(fn (int $i): int => openScholarship('Beasiswa '.$i)->id)->all();

    $added = $this->service->select($this->mentee, array_slice($ids, 0, $max));

    expect($max)->toBeLessThanOrEqual(ScholarshipApplicationService::MAX_SELECTIONS)
        ->and($added)->toBe($max)
        ->and($this->service->selectedCount($this->mentee))->toBe($max)
        ->and($this->service->hasReachedLimit($this->mentee))->toBeTrue()
        ->and($this->service->remainingSlots($this->mentee))->toBe(0);
});

test('a pick past the plan cap is rejected by the backend', function () {
    $max = $this->service->maxSelections($this->mentee);
    $ids = collect(range(1, $max + 1))->map(fn (int $i): int => openScholarship('Beasiswa '.$i)->id)->all();

    $this->service->select($this->mentee, array_slice($ids, 0, $max));

    $added = $this->service->select($this->mentee, [$ids[$max]]);

    expect($added)->toBe(0)
        ->and($this->service->selectedCount($this->mentee))->toBe($max)
        ->and($this->mentee->scholarshipApplications()->where('scholarship_id', $ids[$max])->exists())->toBeFalse();
});

test('a single request that asks for more than the cap only stores the cap', function () {
    $max = $this->service->maxSelections($this->mentee);
    $ids = collect(range(1, $max + 2))->map(fn (int $i): int => openScholarship('Beasiswa '.$i)->id)->all();

    $added = $this->service->select($this->mentee, $ids);

    expect($added)->toBe($max)
        ->and($this->service->selectedCount($this->mentee))->toBe($max);
});

test('the free plan keeps two scholarships when premium is on', function () {
    config(['pricing.enabled' => true]);

    expect($this->service->maxSelections($this->mentee))->toBe((int) config('plans.free.max_scholarships'));
});

test('duplicate selections are never stored twice', function () {
    $scholarship = openScholarship('Beasiswa Duplikat');

    $this->service->select($this->mentee, [$scholarship->id]);
    $this->service->select($this->mentee, [$scholarship->id]);

    expect($this->mentee->scholarshipApplications()->count())->toBe(1);
});

test('the Beasiswa page blocks a pick past the cap with a clear message', function () {
    $max = $this->service->maxSelections($this->mentee);
    collect(range(1, $max + 1))->each(fn (int $i) => openScholarship('Beasiswa '.$i));

    $ids = Scholarship::query()->orderBy('id')->pluck('id')->all();
    $component = Livewire::actingAs($this->mentee)->test(Index::class);

    foreach (array_slice($ids, 0, $max) as $id) {
        $component->call('toggle', $id);
    }

    $component->call('toggle', $ids[$max])
        ->assertDispatched('toast', variant: 'warning')
        ->assertSeeHtml('data-test="limit-callout"');

    expect($this->mentee->scholarshipApplications()->count())->toBe($max);
});

test('applications are ordered by the closest deadline with nulls last', function () {
    $later = openScholarship('Beasiswa Lambat', now()->addDays(30)->toDateString());
    $soon = openScholarship('Beasiswa Segera', now()->addDays(5)->toDateString());
    $none = openScholarship('Beasiswa Tanpa Deadline', now()->addDays(90)->toDateString());
    $none->update(['closing_date' => null]);

    $this->service->select($this->mentee, [$later->id, $soon->id, $none->id]);

    $order = $this->service->orderedApplications($this->mentee)
        ->map(fn (ScholarshipApplication $application): string => $application->scholarship->scholarship_name)
        ->all();

    expect($order)->toBe(['Beasiswa Segera', 'Beasiswa Lambat', 'Beasiswa Tanpa Deadline']);
});

test('the active application is the closest unfinished scholarship', function () {
    $first = openScholarship('Beasiswa Pertama', now()->addDays(3)->toDateString());
    $second = openScholarship('Beasiswa Kedua', now()->addDays(20)->toDateString());

    $this->service->select($this->mentee, [$second->id, $first->id], $first->id);

    expect($this->service->activeApplication($this->mentee)?->scholarship_id)->toBe($first->id)
        ->and($this->service->nextApplication($this->mentee)?->scholarship_id)->toBe($second->id);
});

test('a scholarship whose cycle closed can be selected to prepare for the next one', function () {
    // Keputusan Farhan 2026-12-09: "masuk belum dibuka".
    $expired = Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create([
        'scope' => LocationScope::DalamNegeri,
        'closing_date' => now()->subDay()->toDateString(),
    ]);

    expect($this->service->unavailableIds([$expired->id]))->toBe([])
        ->and($this->service->select($this->mentee, [$expired->id]))->toBe(1);
});

test('a duplicate or team-closed scholarship cannot be selected', function () {
    $original = Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create(['scope' => LocationScope::DalamNegeri]);
    $duplicate = Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create(['scope' => LocationScope::DalamNegeri]);
    $duplicate->forceFill(['duplicate_of_id' => $original->id])->saveQuietly();
    $closed = Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->closed()->create(['scope' => LocationScope::DalamNegeri]);

    expect($this->service->unavailableIds([$duplicate->id, $closed->id]))->toEqualCanonicalizing([$duplicate->id, $closed->id])
        ->and($this->service->select($this->mentee, [$duplicate->id, $closed->id]))->toBe(0);
});

test('a draft scholarship cannot be selected', function () {
    $draft = Scholarship::factory()->forLevel(EducationLevel::S1)->draft()->create([
        'scope' => LocationScope::DalamNegeri,
    ]);

    expect($this->service->select($this->mentee, [$draft->id]))->toBe(0);
    expect($this->mentee->scholarshipApplications()->count())->toBe(0);
});

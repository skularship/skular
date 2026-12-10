<?php

use App\Contracts\ScholarshipCalendarServiceInterface;
use App\Enums\ScholarshipStatus;
use App\Livewire\Scholarships\Calendar;
use App\Models\Scholarship;
use App\Models\User;

/**
 * Kalender Beasiswa (masukan mentee 2026-12-06): dated scholarships land in their open/close months, undated ones
 * in the month they usually open.
 */
test('the calendar places scholarships by opening, closing and usual month', function () {
    $dated = Scholarship::factory()->create(['opening_date' => '2027-02-10', 'closing_date' => '2027-04-12']);
    $usual = Scholarship::factory()->create(['opening_date' => null, 'closing_date' => null, 'usual_open_month' => 9]);

    $months = app(ScholarshipCalendarServiceInterface::class)->months(2027);

    expect(collect($months[1]['items'])->where('id', $dated->id)->first()['kind'])->toBe('open')
        ->and(collect($months[3]['items'])->where('id', $dated->id)->first()['kind'])->toBe('close')
        ->and(collect($months[8]['items'])->where('id', $usual->id)->first()['kind'])->toBe('usual');
});

test('the calendar page opens for a mentee', function () {
    $this->actingAs(User::factory()->profiled()->create())
        ->get(route('scholarships.calendar'))
        ->assertOk()
        ->assertSeeHtml('data-test="calendar-months"');
});

/**
 * Revisi 2026-12-10 (Farhan): the calendar filters like the Beasiswa list, and the Daftar / Kalender switch keeps
 * the filter.
 */
test('the calendar filters by jenjang, search and pilihanku', function () {
    $s1 = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Alpha', 'level' => 'S1', 'opening_date' => '2027-02-10', 'closing_date' => null]);
    $s2 = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Beta', 'level' => 'S2', 'opening_date' => '2027-02-11', 'closing_date' => null]);
    $calendar = app(ScholarshipCalendarServiceInterface::class);

    $ids = fn (array $month): array => collect($month['agenda'])->flatMap(fn (array $day) => $day['items'])->pluck('id')->all();

    expect($ids($calendar->month(2027, 2)))->toContain($s1->id, $s2->id)
        ->and($ids($calendar->month(2027, 2, null, ['level' => 'S2'])))->toBe([$s2->id])
        ->and($ids($calendar->month(2027, 2, null, ['search' => 'alpha'])))->toBe([$s1->id])
        ->and($ids($calendar->month(2027, 2, null, ['mine' => true])))->toBe([]);
});

test('the calendar page shows the view switch and filter panel', function () {
    $this->actingAs(User::factory()->profiled()->create())
        ->get(route('scholarships.calendar', ['jenjang' => 'S2']))
        ->assertOk()
        ->assertSeeHtml('data-test="scholarship-view-switch"')
        ->assertSeeHtml('data-test="calendar-filter-panel"')
        ->assertSee('jenjang=S2', false);
});

/**
 * Revisi 2026-12-10 (Farhan): press and hold a name in the calendar to preview it; drafts never preview.
 */
test('the calendar preview returns a public scholarship and hides drafts', function () {
    $active = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Gamma']);
    $draft = Scholarship::factory()->create(['status' => ScholarshipStatus::Draft]);

    $component = Livewire\Livewire::actingAs(User::factory()->profiled()->create())
        ->test(Calendar::class);

    expect($component->instance()->preview($active->id))->toMatchArray(['id' => $active->id, 'name' => 'Beasiswa Gamma'])
        ->and($component->instance()->preview($draft->id))->toBeNull();

    $component->assertSeeHtml('data-test="calendar-preview"');
});

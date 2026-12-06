<?php

use App\Contracts\ScholarshipCalendarServiceInterface;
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

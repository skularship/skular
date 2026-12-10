<?php

use App\Contracts\CommunitySignalServiceInterface;
use App\Enums\ApplicationStatus;
use App\Enums\StudyField;
use App\Livewire\Scholarships\Show;
use App\Models\ApplicationStageResult;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Livewire\Livewire;

/**
 * P5 2026-12-08 (objektif 7): anonymous community signals. A number shows only with enough mentees behind it, the viewer
 * is never counted as "others", and no name or id reaches the page.
 */
function communityApplicants(Scholarship $scholarship, int $count, array $user = [], array $application = []): void
{
    User::factory()->count($count)->create($user)->each(fn (User $mentee) => ScholarshipApplication::factory()->create([
        'user_id' => $mentee->id,
        'scholarship_id' => $scholarship->id,
        ...$application,
    ]));
}

test('below the minimum nothing is shown, at the minimum the count appears', function () {
    $scholarship = Scholarship::factory()->create();
    $viewer = User::factory()->profiled()->create();
    communityApplicants($scholarship, 4);

    expect(app(CommunitySignalServiceInterface::class)->forScholarship($scholarship, $viewer)['preparing'])->toBeNull();

    communityApplicants($scholarship, 1);
    cache()->flush();

    expect(app(CommunitySignalServiceInterface::class)->forScholarship($scholarship, $viewer)['preparing'])->toBe(5);
});

test('the viewer is left out of the counts and same study field is counted apart', function () {
    $scholarship = Scholarship::factory()->create();
    $viewer = User::factory()->profiled()->create(['study_field' => StudyField::Teknik]);
    ScholarshipApplication::factory()->create(['user_id' => $viewer->id, 'scholarship_id' => $scholarship->id]);
    communityApplicants($scholarship, 5, ['study_field' => StudyField::Teknik]);
    communityApplicants($scholarship, 2, ['study_field' => StudyField::Sains]);

    $signals = app(CommunitySignalServiceInterface::class)->forScholarship($scholarship, $viewer);

    expect($signals['preparing'])->toBe(7)
        ->and($signals['same_field'])->toBe(['count' => 5, 'label' => StudyField::Teknik->getLabel()]);
});

test('reported stage results show how many passed once enough mentees reported', function () {
    $scholarship = Scholarship::factory()->create();
    communityApplicants($scholarship, 6, [], ['status' => ApplicationStatus::Submitted]);
    $scholarship->applications()->get()->each(fn (ScholarshipApplication $application, int $index) => ApplicationStageResult::query()->create([
        'scholarship_application_id' => $application->id,
        'stage' => 'Administrasi',
        'outcome' => $index < 4 ? 'lolos' : 'tidak',
    ]));

    $signals = app(CommunitySignalServiceInterface::class)->forScholarship($scholarship);

    expect($signals['submitted'])->toBe(6)
        ->and($signals['stages'])->toBe([['stage' => 'Administrasi', 'reported' => 6, 'passed' => 4]]);
});

test('the scholarship page shows the folded signal without names', function () {
    $scholarship = Scholarship::factory()->create();
    communityApplicants($scholarship, 5, ['name' => 'Nama Rahasia Mentee']);

    Livewire::actingAs(User::factory()->profiled()->create())->test(Show::class, ['scholarship' => $scholarship])
        ->assertSeeHtml('data-test="community-signals"')
        ->assertSee('5 mentee Skular lain lagi menyiapkan beasiswa ini')
        ->assertDontSee('Nama Rahasia Mentee');
});

<?php

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Data\ScholarshipMatchData;
use App\Data\UserProfileData;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\MatchTier;
use App\Enums\SpecialGroup;
use App\Livewire\Track\Test;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use App\Support\LanguageScore;

/**
 * Revisi 2026-12-10 (celah profiling dan data beasiswa): school grade / graduate limits, minimum language scores read
 * from the Tes Bahasa answer, groups a scholarship is only for, and "semester akhir".
 */
function limitMatch(array $mentee, array $scholarship, ?string $test_score = null): ScholarshipMatchData
{
    $row = Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create([
        'scope' => LocationScope::DalamNegeri,
        'eligibility_checked_at' => now(),
        ...$scholarship,
    ]);
    $user = User::factory()->profiled()->create([
        'desired_level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
        ...$mentee,
    ]);

    if ($test_score !== null) {
        ScholarshipApplication::factory()->for($user)->create(['test_score' => $test_score]);
    }

    $match = app(ScholarshipMatchingServiceInterface::class)->matchOne(UserProfileData::fromUser($user), $row);

    expect($match)->not->toBeNull();

    return $match;
}

function limitReason(ScholarshipMatchData $match, string $label): mixed
{
    return collect($match->reasons)->firstWhere('label', $label);
}

test('a kelas 12 scholarship fits kelas 12, not kelas 11, and asks the others', function () {
    $limit = ['school_grades' => [12]];
    $fit = limitMatch(['level' => EducationLevel::SMA, 'school_grade' => 12], $limit);
    $miss = limitMatch(['level' => EducationLevel::SMA, 'school_grade' => 11], $limit);
    $unknown = limitMatch(['level' => EducationLevel::SMA], $limit);
    $college = limitMatch(['level' => EducationLevel::S1, 'current_semester' => 3], $limit);

    expect(limitReason($fit, 'Kelas')->satisfied)->toBeTrue()
        ->and($miss->tier)->toBe(MatchTier::Low)
        ->and(limitReason($unknown, 'Kelas')->informational)->toBeTrue()
        ->and($college->tier)->toBe(MatchTier::Low);
});

test('graduates are accepted only within the allowed years', function () {
    $limit = ['school_grades' => [12], 'max_graduate_years' => 2];
    $recent = limitMatch(['level' => EducationLevel::SMA, 'graduation_year' => (int) now()->year - 1], $limit);
    $old = limitMatch(['level' => EducationLevel::SMA, 'graduation_year' => (int) now()->year - 4], $limit);
    $students_only = limitMatch(['level' => EducationLevel::SMA, 'graduation_year' => (int) now()->year], ['school_grades' => [12]]);

    expect(limitReason($recent, 'Kelas')->satisfied)->toBeTrue()
        ->and($old->tier)->toBe(MatchTier::Low)
        ->and($students_only->tier)->toBe(MatchTier::Low);
});

test('a language minimum is read from the Tes Bahasa score and never rules a mentee out', function () {
    $limit = ['language_minimums' => ['ielts' => 6.5, 'toefl_ibt' => 80]];
    $met = limitMatch([], $limit, 'IELTS 7.0');
    $short = limitMatch([], $limit, 'ielts 6');
    $unknown = limitMatch([], $limit);

    expect(limitReason($met, 'Skor bahasa')->satisfied)->toBeTrue()
        ->and($met->tier)->toBe(MatchTier::VeryGood)
        ->and(limitReason($short, 'Skor bahasa')->satisfied)->toBeFalse()
        ->and($short->tier)->toBe(MatchTier::Good)
        ->and(limitReason($unknown, 'Skor bahasa')->informational)->toBeTrue()
        ->and(Scholarship::factory()->make($limit)->askedSelectionNeeds()['tes'])->toBeTrue();
});

test('free text language scores are parsed per test', function () {
    expect(LanguageScore::parse('IELTS 6,5 dan TOEFL ITP 550'))->toBe(['ielts' => 6.5, 'toefl_itp' => 550.0])
        ->and(LanguageScore::parse('toefl 85'))->toBe(['toefl_ibt' => 85.0])
        ->and(LanguageScore::parse('Duolingo 120'))->toBe(['duolingo' => 120.0])
        ->and(LanguageScore::parse('523'))->toBe([]);
});

test('a group-only scholarship is explained and never called Sangat Cocok', function () {
    $match = limitMatch([], ['special_groups' => [SpecialGroup::Santri->value]]);

    expect(limitReason($match, 'Khusus')->informational)->toBeTrue()
        ->and($match->tier)->toBe(MatchTier::Good);
});

test('a scholarship from semester 7 reads as semester akhir', function () {
    expect(Scholarship::factory()->forLevel(EducationLevel::S1)->make(['min_semester' => 7, 'max_semester' => null])->semesterLabel())
        ->toBe('semester akhir (7 ke atas)');
});

test('the hand-checked limits are applied from the curated data', function () {
    $service = app(CuratedScholarshipServiceInterface::class);
    $entry = collect($service->entries())->firstWhere('slug', 'santri-baznas');
    $scholarship = Scholarship::factory()->infoOnly()->create(['scholarship_name' => $entry['names'][0], 'level' => EducationLevel::from($entry['levels'][0])]);

    $service->apply($scholarship, $entry);
    $scholarship->refresh();

    expect($scholarship->schoolGrades())->toBe([12])
        ->and($scholarship->specialGroups())->toBe([SpecialGroup::Santri])
        ->and($scholarship->scope)->toBe(LocationScope::DalamNegeri);
});

test('a school student starts college at semester 1, so later-semester scholarships do not fit yet', function () {
    $student = ['level' => EducationLevel::SMA, 'school_grade' => 12];
    $later = limitMatch($student, ['min_semester' => 3, 'max_semester' => 6]);
    $first = limitMatch($student, ['min_semester' => 1, 'max_semester' => 6]);

    expect($later->tier)->toBe(MatchTier::Low)
        ->and(limitReason($later, 'Semester')->satisfied)->toBeFalse()
        ->and(limitReason($later, 'Semester')->detail)->toContain('belum kuliah')
        ->and(limitReason($first, 'Semester')->satisfied)->toBeTrue()
        ->and(limitReason($first, 'Semester')->informational)->toBeFalse();
});

test('an out-of-scope scholarship names the real reason, not always the level', function () {
    $user = User::factory()->profiled()->create([
        'level' => EducationLevel::SMA,
        'desired_level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
    ]);
    $profile = UserProfileData::fromUser($user);
    $service = app(ScholarshipMatchingServiceInterface::class);
    $abroad = Scholarship::factory()->forLevel(EducationLevel::S1)->create(['scope' => LocationScope::LuarNegeri]);
    $masters = Scholarship::factory()->forLevel(EducationLevel::S2)->create(['scope' => LocationScope::DalamNegeri]);

    expect($service->matchOne($profile, $abroad))->toBeNull()
        ->and($service->outOfScopeReason($profile, $abroad))->toContain('luar negeri')
        ->and($service->outOfScopeReason($profile, $masters))->toContain('S2');
});

test('the Tes Bahasa step shows the target and whether the saved score reaches it', function () {
    $scholarship = Scholarship::factory()->create(['language_minimums' => ['ielts' => 6.5]]);
    $application = ScholarshipApplication::factory()->for($scholarship)->create(['test_score' => 'IELTS 6']);

    Livewire\Livewire::actingAs($application->user)->test(Test::class, ['application' => $application])
        ->assertSeeHtml('data-test="test-target"')
        ->assertSee('IELTS 6,5')
        ->assertSeeHtml('data-test="test-target-short"');
});

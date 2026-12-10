<?php

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Data\ScholarshipMatchData;
use App\Data\UserProfileData;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\LocationScope;
use App\Enums\MatchTier;
use App\Models\Scholarship;
use App\Models\User;

/**
 * Scholarships limited to one gender (revisi 2026-12-09): a mismatch is "Kurang Cocok", an unanswered gender is not
 * ruled out but stays at most "Cocok", and the hand-checked women-only scholarships carry the limit.
 */
function genderMatch(?Gender $gender, ?Gender $limit): ScholarshipMatchData
{
    $scholarship = Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create([
        'scope' => LocationScope::DalamNegeri,
        'gender' => $limit,
        'eligibility_checked_at' => now(),
    ]);
    $mentee = User::factory()->profiled()->create([
        'level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
        'gender' => $gender,
    ]);

    $match = app(ScholarshipMatchingServiceInterface::class)->matchOne(UserProfileData::fromUser($mentee), $scholarship);

    expect($match)->not->toBeNull();

    return $match;
}

test('a women-only scholarship fits a woman, not a man, and asks the others to answer', function () {
    $fit = genderMatch(Gender::Perempuan, Gender::Perempuan);
    $miss = genderMatch(Gender::LakiLaki, Gender::Perempuan);
    $unknown = genderMatch(null, Gender::Perempuan);
    $open = genderMatch(Gender::LakiLaki, null);

    $reason = fn ($match) => collect($match->reasons)->firstWhere('label', 'Jenis kelamin');

    expect($reason($fit)->satisfied)->toBeTrue()
        ->and($miss->tier)->toBe(MatchTier::Low)
        ->and($reason($miss)->satisfied)->toBeFalse()
        ->and($unknown->tier)->not->toBe(MatchTier::Low)
        ->and($unknown->tier)->not->toBe(MatchTier::VeryGood)
        ->and($reason($unknown)->informational)->toBeTrue()
        ->and($reason($open))->toBeNull();
});

test('the hand-checked women-only scholarships carry the limit', function () {
    $service = app(CuratedScholarshipServiceInterface::class);
    $entry = collect($service->entries())->firstWhere('slug', 'u-go');
    $scholarship = Scholarship::factory()->infoOnly()->create(['scholarship_name' => $entry['names'][0], 'level' => EducationLevel::from($entry['levels'][0])]);

    $service->apply($scholarship, $entry);

    expect($scholarship->refresh()->gender)->toBe(Gender::Perempuan);
});

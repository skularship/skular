<?php

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Data\ScholarshipMatchData;
use App\Data\UserProfileData;
use App\Enums\DoubleFunding;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\MatchTier;
use App\Enums\SpecialGroup;
use App\Livewire\Profiling\Wizard;
use App\Livewire\Scholarships\Index;
use App\Models\Cluster;
use App\Models\Scholarship;
use App\Models\User;
use Livewire\Livewire;

/**
 * Permintaan Farhan 2026-12-11: destination countries, double funding and disability (profiling, matching, filters,
 * curated data).
 */
function audienceMatch(array $mentee, array $scholarship): ScholarshipMatchData
{
    $row = Scholarship::factory()->forLevel(EducationLevel::S2)->withoutRequirements()->create([
        'scope' => LocationScope::LuarNegeri,
        'eligibility_checked_at' => now(),
        ...$scholarship,
    ]);
    $user = User::factory()->profiled()->create([
        'level' => EducationLevel::S1,
        'desired_level' => EducationLevel::S2,
        'desired_location' => LocationScope::LuarNegeri,
        ...$mentee,
    ]);

    $match = app(ScholarshipMatchingServiceInterface::class)->matchOne(UserProfileData::fromUser($user), $row);

    expect($match)->not->toBeNull();

    return $match;
}

function audienceReason(ScholarshipMatchData $match, string $label): mixed
{
    return collect($match->reasons)->firstWhere('label', $label);
}

test('a programme in the mentee\'s country fits, another country is at most Cocok, no answer only informs', function () {
    $fits = audienceMatch(['desired_countries' => ['Jepang', 'Korea Selatan']], ['destination_countries' => ['Jepang']]);
    $other = audienceMatch(['desired_countries' => ['Inggris']], ['destination_countries' => ['Jepang']]);
    $unknown = audienceMatch(['desired_countries' => null], ['destination_countries' => ['Jepang']]);

    expect(audienceReason($fits, 'Negara')->satisfied)->toBeTrue()
        ->and($fits->tier)->toBe(MatchTier::VeryGood)
        ->and(audienceReason($other, 'Negara')->satisfied)->toBeFalse()
        ->and($other->tier)->toBe(MatchTier::Good)
        ->and(audienceReason($unknown, 'Negara')->informational)->toBeTrue()
        ->and($unknown->tier)->toBe(MatchTier::VeryGood);
});

test('a scholarship that forbids double funding does not fit a mentee holding another scholarship', function () {
    $holder = audienceMatch(['other_scholarship' => true], ['double_funding' => DoubleFunding::TidakBoleh]);
    $free = audienceMatch(['other_scholarship' => false], ['double_funding' => DoubleFunding::TidakBoleh]);
    $unknown = audienceMatch(['other_scholarship' => null], ['double_funding' => DoubleFunding::TidakBoleh]);
    $allowed = audienceMatch(['other_scholarship' => true], ['double_funding' => DoubleFunding::Boleh]);

    expect($holder->tier)->toBe(MatchTier::Low)
        ->and(audienceReason($holder, 'Beasiswa lain')->satisfied)->toBeFalse()
        ->and($free->tier)->toBe(MatchTier::VeryGood)
        ->and(audienceReason($unknown, 'Beasiswa lain')->informational)->toBeTrue()
        ->and($allowed->tier)->toBe(MatchTier::VeryGood);
});

test('a disability-only scholarship fits a mentee who said so, not one who said no, and asks the others', function () {
    $only = ['special_groups' => [SpecialGroup::Disabilitas->value]];

    expect(audienceMatch(['has_disability' => true], $only)->tier)->toBe(MatchTier::VeryGood)
        ->and(audienceMatch(['has_disability' => false], $only)->tier)->toBe(MatchTier::Low)
        ->and(audienceMatch(['has_disability' => null], $only)->tier)->toBe(MatchTier::Good);
});

test('a disability lane is pointed out to a mentee with a disability only', function () {
    expect(audienceReason(audienceMatch(['has_disability' => true], ['disability_lane' => true]), 'Disabilitas'))->not->toBeNull()
        ->and(audienceReason(audienceMatch(['has_disability' => null], ['disability_lane' => true]), 'Disabilitas'))->toBeNull();
});

test('the catalog filters by destination country, regional province and disability', function () {
    Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Negeri Sakura', 'destination_countries' => ['Jepang']]);
    Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Negeri Ratu', 'destination_countries' => ['Inggris']]);
    Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Kabupaten Aceh', 'provinces' => ['Aceh']]);
    Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Jalur Inklusi', 'disability_lane' => true]);

    Livewire::actingAs(User::factory()->create())
        ->test(Index::class)
        ->set('country', 'Jepang')
        ->assertSee('Beasiswa Negeri Sakura')
        ->assertDontSee('Beasiswa Negeri Ratu')
        ->set('country', '')
        ->set('province', 'Aceh')
        ->assertSee('Beasiswa Kabupaten Aceh')
        ->assertDontSee('Beasiswa Negeri Sakura')
        ->set('province', '')
        ->set('special', 'disabilitas')
        ->assertSee('Beasiswa Jalur Inklusi')
        ->assertDontSee('Beasiswa Kabupaten Aceh');
});

test('profiling keeps the optional answers and drops countries when studying in Indonesia', function () {
    $cluster = Cluster::factory()->create(['name' => 'engineering']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [
            ...validProfilingAnswers($cluster->id),
            'desired_location' => 'luar_negeri',
            'desired_countries' => ['Jepang', 'Atlantis'],
            'other_scholarship' => '1',
            'has_disability' => '0',
        ])
        ->assertHasErrors('desired_countries.1');

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [
            ...validProfilingAnswers($cluster->id),
            'desired_location' => 'luar_negeri',
            'desired_countries' => ['Jepang'],
            'other_scholarship' => '1',
            'has_disability' => '0',
        ])
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->desired_countries)->toBe(['Jepang'])
        ->and($user->other_scholarship)->toBeTrue()
        ->and($user->has_disability)->toBeFalse();

    Livewire::actingAs($user)
        ->test(Wizard::class)
        ->call('submit', [...validProfilingAnswers($cluster->id), 'desired_location' => 'dalam_negeri', 'desired_countries' => ['Jepang']])
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->desired_countries)->toBeNull()
        ->and($user->has_disability)->toBeNull();
});

test('the curated data sets the destination country and the double funding rule', function () {
    $service = app(CuratedScholarshipServiceInterface::class);
    $chevening = collect($service->entries())->firstWhere('slug', 'chevening');
    $bakti = collect($service->entries())->firstWhere('slug', 'bakti-bca');
    $a = Scholarship::factory()->infoOnly()->create(['scholarship_name' => $chevening['names'][0], 'level' => EducationLevel::from($chevening['levels'][0])]);
    $b = Scholarship::factory()->infoOnly()->create(['scholarship_name' => $bakti['names'][0], 'level' => EducationLevel::from($bakti['levels'][0])]);

    $service->apply($a, $chevening);
    $service->apply($b, $bakti);

    expect($a->refresh()->destinationCountries())->toBe(['Inggris'])
        ->and($b->refresh()->double_funding)->toBe(DoubleFunding::TidakBoleh);
});

test('the detail page shows the country, double funding and disability lines', function () {
    $scholarship = Scholarship::factory()->create([
        'destination_countries' => ['Jepang'],
        'double_funding' => DoubleFunding::TidakBoleh,
        'disability_lane' => true,
    ]);

    $this->actingAs(User::factory()->profiled()->create())
        ->get(route('scholarships.show', $scholarship))
        ->assertSee('Kuliahnya di Jepang')
        ->assertSee('Tidak boleh sambil menerima beasiswa lain.')
        ->assertSee('Ada jalur atau kuota khusus penyandang disabilitas.');
});

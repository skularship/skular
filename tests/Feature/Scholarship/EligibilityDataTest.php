<?php

use App\Ai\Agents\ScholarshipResearchAgent;
use App\Contracts\ScholarshipDataHealthServiceInterface;
use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Data\UserProfileData;
use App\Enums\CampusType;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\MatchTier;
use App\Enums\ScholarshipStatus;
use App\Enums\StudyField;
use App\Models\Scholarship;
use Illuminate\Support\Facades\Http;

/**
 * An S1 mentee at a private campus, studying law, from Jawa Timur.
 */
function eligibilityProfile(array $overrides = []): UserProfileData
{
    return new UserProfileData(...[
        'level' => EducationLevel::S1,
        'age' => 21,
        'gpa' => 3.6,
        'has_sktm' => false,
        'desired_level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
        'current_semester' => 4,
        'campus_type' => CampusType::Swasta,
        'campus_name' => 'UGM',
        'study_field' => StudyField::SosialHukum,
        'province' => 'Jawa Timur',
        ...$overrides,
    ]);
}

/**
 * The research answer with eligibility limits and a schedule.
 *
 * @return array<string, mixed>
 */
function eligibilityResearch(array $overrides = []): array
{
    return [
        'documents' => [['name' => 'Transkrip nilai', 'detail' => '', 'required' => true, 'example' => '', 'source_id' => 'umum', 'source_quote' => '']],
        // Only these three are quoted from the page; the other limits have no source (strict, 2026-12-08).
        'field_sources' => [
            ['field' => 'study_fields', 'source_id' => 'S1', 'source_quote' => 'Mahasiswa S1 PTN jurusan STEM'],
            ['field' => 'campus_types', 'source_id' => 'S1', 'source_quote' => 'Mahasiswa S1 PTN jurusan STEM'],
            ['field' => 'min_gpa', 'source_id' => 'S1', 'source_quote' => 'IPK minimal 3,25'],
        ],
        'stages' => [],
        'files' => [],
        'requires_essay' => true,
        'requires_interview' => false,
        'requires_language_test' => false,
        'requirement_tags' => [],
        'min_semester' => 0,
        'max_semester' => 0,
        'min_gpa' => 3.25,
        'max_age' => 23,
        'sktm_required' => false,
        'study_fields' => ['sains', 'teknologi', 'teknik', 'ngawur'],
        'campus_types' => ['negeri'],
        'campuses' => ['Universitas Gadjah Mada (UGM)', 'Institut Teknologi Bandung (ITB)', 'universitas gadjah mada (ugm)'],
        'provinces' => ['Provinsi Jawa Timur', 'Atlantis'],
        'opening_date' => now()->addMonth()->format('Y-m-d'),
        'closing_date' => now()->addMonths(2)->format('Y-m-d'),
        'usual_open_month' => 3,
        ...$overrides,
    ];
}

test('a study field, campus kind or province the mentee does not meet makes the scholarship Kurang Cocok, with the reason', function () {
    $matching = app(ScholarshipMatchingServiceInterface::class);

    $stem = Scholarship::factory()->create(['level' => EducationLevel::S1, 'study_fields' => ['sains', 'teknologi', 'teknik']]);
    $ptn = Scholarship::factory()->create(['level' => EducationLevel::S1, 'campus_types' => ['negeri']]);
    $jabar = Scholarship::factory()->create(['level' => EducationLevel::S1, 'provinces' => ['Jawa Barat']]);
    $open = Scholarship::factory()->create(['level' => EducationLevel::S1, 'study_fields' => [], 'campus_types' => ['negeri', 'swasta', 'luar_negeri']]);

    $stem_match = $matching->matchOne(eligibilityProfile(), $stem);
    expect($stem_match->tier)->toBe(MatchTier::Low)
        ->and(collect($stem_match->reasons)->firstWhere('label', 'Jurusan')->detail)->toContain('Sains (MIPA)')->toContain('Sosial, hukum & politik');

    expect($matching->matchOne(eligibilityProfile(), $ptn)->tier)->toBe(MatchTier::Low)
        ->and($matching->matchOne(eligibilityProfile(), $jabar)->tier)->toBe(MatchTier::Low)
        ->and($matching->matchOne(eligibilityProfile(), $open)->tier)->toBe(MatchTier::VeryGood);

    // A matching answer passes; an unanswered one is only explained.
    expect($matching->matchOne(eligibilityProfile(['study_field' => StudyField::Teknik]), $stem)->tier)->toBe(MatchTier::VeryGood)
        ->and($matching->matchOne(eligibilityProfile(['study_field' => null]), $stem)->tier)->toBe(MatchTier::VeryGood)
        ->and($matching->matchOne(eligibilityProfile(['province' => null]), $jabar)->tier)->toBe(MatchTier::VeryGood);
});

test('the campus kind is only held against the mentee for a scholarship at the level they study now', function () {
    $s2_ptn = Scholarship::factory()->create(['level' => EducationLevel::S2, 'campus_types' => ['negeri']]);
    $profile = eligibilityProfile(['desired_level' => EducationLevel::S2]);

    $match = app(ScholarshipMatchingServiceInterface::class)->matchOne($profile, $s2_ptn);

    expect($match->tier)->toBe(MatchTier::VeryGood)
        ->and(collect($match->reasons)->firstWhere('label', 'Kampus')->informational)->toBeTrue();
});

test('a campus list matches names leniently and an unknown campus only asks to check', function () {
    $partners = Scholarship::factory()->create(['level' => EducationLevel::S1, 'campuses' => ['Universitas Gadjah Mada (UGM)', 'Institut Teknologi Bandung']]);
    $matching = app(ScholarshipMatchingServiceInterface::class);

    expect($partners->acceptsCampus('UGM'))->toBeTrue()
        ->and($partners->acceptsCampus('universitas gadjah mada'))->toBeTrue()
        ->and($partners->acceptsCampus('ITB'))->toBeTrue()
        ->and($partners->acceptsCampus('Universitas Brawijaya'))->toBeFalse();

    expect($matching->matchOne(eligibilityProfile(), $partners)->tier)->toBe(MatchTier::VeryGood)
        ->and($matching->matchOne(eligibilityProfile(['campus_name' => 'Universitas Brawijaya']), $partners)->tier)->toBe(MatchTier::Good);
});

test('a scholarship whose limits nobody checked is never Sangat Cocok', function () {
    $unchecked = Scholarship::factory()->create(['level' => EducationLevel::S1, 'eligibility_checked_at' => null]);

    $match = app(ScholarshipMatchingServiceInterface::class)->matchOne(eligibilityProfile(), $unchecked);

    expect($match->tier)->toBe(MatchTier::Good)
        ->and(collect($match->reasons)->pluck('label'))->toContain('Syarat');
});

test('the research fills the eligibility limits and the schedule, cleaned, and never touches limits the team checked', function () {
    Http::fake(['93.184.215.20/*' => Http::response('<html><body><p>Mahasiswa S1 PTN jurusan STEM, IPK minimal 3,25.</p></body></html>', 200, ['Content-Type' => 'text/html'])]);
    ScholarshipResearchAgent::fake([eligibilityResearch(), eligibilityResearch()])->preventStrayPrompts();

    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.20/beasiswa', 'eligibility_checked_at' => null, 'opening_date' => null, 'closing_date' => null, 'usual_open_month' => null, 'minimum_value' => null, 'maximum_age' => null]);
    app(ScholarshipResearchServiceInterface::class)->research($scholarship);
    $scholarship->refresh();

    expect($scholarship->study_fields)->toBe(['sains', 'teknologi', 'teknik'])
        ->and($scholarship->campus_types)->toBe(['negeri'])
        // Campuses, provinces, age and dates are not written in the source: left unchecked instead of guessed.
        ->and($scholarship->campuses)->toBeNull()
        ->and($scholarship->provinces)->toBeNull()
        ->and($scholarship->minimumGpa())->toBe(3.25)
        ->and($scholarship->maximum_age)->toBeNull()
        ->and($scholarship->closing_date)->toBeNull()
        ->and($scholarship->usual_open_month)->toBe(3)
        ->and($scholarship->eligibility_source)->toBe('ai')
        ->and($scholarship->eligibilityChecked())->toBeTrue();

    $team = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.20/lain', 'eligibility_source' => 'admin', 'study_fields' => [], 'maximum_age' => null]);
    app(ScholarshipResearchServiceInterface::class)->research($team);
    $team->refresh();

    expect($team->study_fields)->toBe([])
        ->and($team->maximum_age)->toBeNull()
        ->and($team->eligibility_source)->toBe('admin');
});

test('the nightly research fills unchecked scholarships only, and the data health shows what is missing', function () {
    Http::fake(['93.184.215.21/*' => Http::response('<html><body><p>Persyaratan umum.</p></body></html>', 200, ['Content-Type' => 'text/html'])]);
    ScholarshipResearchAgent::fake([eligibilityResearch()])->preventStrayPrompts();

    $unchecked = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.21/a', 'eligibility_checked_at' => null, 'status' => ScholarshipStatus::Active]);
    Scholarship::factory()->create(['link' => 'https://93.184.215.21/b', 'status' => ScholarshipStatus::Active]);
    Scholarship::factory()->create(['link' => null, 'eligibility_checked_at' => null, 'status' => ScholarshipStatus::Active]);

    $health = app(ScholarshipDataHealthServiceInterface::class);
    expect($health->summary()['checks']['kelayakan']['filled'])->toBe(1)
        ->and($health->missing($unchecked))->toContain('Syarat kelayakan');

    $this->artisan('scholarships:research', ['--limit' => 5])->assertSuccessful();

    expect($unchecked->refresh()->eligibilityChecked())->toBeTrue()
        ->and($health->summary()['checks']['kelayakan']['filled'])->toBe(2);
    ScholarshipResearchAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'syarat kelayakan'));
});

test('marking the limits as checked by the team stamps them, clearing the mark makes them unchecked again', function () {
    $scholarship = Scholarship::factory()->create(['eligibility_checked_at' => null]);

    $scholarship->update(['eligibility_source' => 'admin', 'study_fields' => ['pendidikan']]);
    expect($scholarship->refresh()->eligibilityChecked())->toBeTrue();

    $scholarship->update(['eligibility_source' => null]);
    expect($scholarship->refresh()->eligibilityChecked())->toBeFalse();
});

test('a school student is matched on the report grade and an IPK minimum only informs', function () {
    $matching = app(ScholarshipMatchingServiceInterface::class);
    $student = eligibilityProfile(['level' => EducationLevel::SMA, 'desired_level' => EducationLevel::S1, 'gpa' => null, 'report_average' => 82.0, 'current_semester' => null]);
    $ipk_only = Scholarship::factory()->create(['level' => EducationLevel::S1, 'minimum_value' => 3.0]);
    $rapor_high = Scholarship::factory()->create(['level' => EducationLevel::S1, 'minimum_value' => null, 'minimum_report' => 85]);
    $rapor_ok = Scholarship::factory()->create(['level' => EducationLevel::S1, 'minimum_value' => null, 'minimum_report' => 80]);

    $reason = fn (Scholarship $scholarship) => collect($matching->matchOne($student, $scholarship)->reasons)->firstWhere('label', 'Nilai');

    expect($reason($ipk_only)->satisfied)->toBeTrue()
        ->and($reason($ipk_only)->informational)->toBeTrue()
        ->and($reason($rapor_high)->satisfied)->toBeFalse()
        ->and($reason($rapor_ok)->satisfied)->toBeTrue()
        ->and($student->usesReportGrade())->toBeTrue()
        ->and(eligibilityProfile(['current_semester' => 1])->usesReportGrade())->toBeTrue()
        ->and(eligibilityProfile()->usesReportGrade())->toBeFalse();
});

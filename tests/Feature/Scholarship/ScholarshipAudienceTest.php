<?php

use App\Contracts\ScholarshipAudienceServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Models\Scholarship;
use App\Services\ScholarshipAudienceService;

/**
 * The audience installer (revisi 2026-12-11): fills only empty audience columns from audience.json, never touches
 * a row an admin rated or the team checked, and fixes rows that name a country abroad but say dalam negeri.
 */
function audienceFile(array $scholarships): string
{
    $path = tempnam(sys_get_temp_dir(), 'audience').'.json';
    file_put_contents($path, json_encode(['scholarships' => $scholarships]));

    return $path;
}

it('fills only the empty audience columns and leaves admin rated rows alone', function () {
    $riau = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Riau Cerdas', 'level' => EducationLevel::S1, 'scope' => null, 'provinces' => []]);
    $known = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Riau  cerdas', 'level' => EducationLevel::S2, 'scope' => LocationScope::DalamNegeri, 'provinces' => ['Kepulauan Riau']]);
    $rated = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Riau Cerdas', 'level' => EducationLevel::S3, 'scope' => null, 'provinces' => [], 'quality_source' => 'admin']);

    $service = new ScholarshipAudienceService(audienceFile([
        ['names' => ['Beasiswa Riau Cerdas'], 'scope' => 'dalam_negeri', 'provinces' => ['Riau', 'Bukan Provinsi']],
        ['names' => ['Beasiswa Yang Tidak Ada'], 'scope' => 'luar_negeri'],
    ]));

    $dry = $service->apply(false);
    expect($dry['missing'])->toBe(['Beasiswa Yang Tidak Ada'])
        ->and($riau->fresh()->provinces)->toBe([]);

    $service->apply(true);

    expect($riau->fresh()->scope)->toBe(LocationScope::DalamNegeri)
        ->and($riau->fresh()->provinces)->toBe(['Riau'])
        ->and($known->fresh()->provinces)->toBe(['Kepulauan Riau'])
        ->and($rated->fresh()->scope)->toBeNull()
        ->and($rated->fresh()->provinces)->toBe([]);
});

it('fixes a wrong scope only on rows the team did not check', function () {
    $fulbright = Scholarship::factory()->create(['scholarship_name' => 'Fulbright Master Indonesia', 'level' => EducationLevel::S2, 'scope' => LocationScope::DalamNegeri, 'destination_countries' => ['Amerika Serikat']]);
    $checked = Scholarship::factory()->create(['scholarship_name' => 'CIMB ASEAN Scholarship', 'level' => EducationLevel::S1, 'scope' => LocationScope::DalamNegeri, 'destination_countries' => ['Malaysia'], 'eligibility_source' => 'admin']);
    $lpdp = Scholarship::factory()->create(['scholarship_name' => 'LPDP Beasiswa Reguler', 'level' => EducationLevel::S2, 'scope' => LocationScope::DalamNegeri]);

    $result = (new ScholarshipAudienceService(audienceFile([
        ['names' => ['LPDP Beasiswa Reguler'], 'scope' => 'keduanya'],
    ])))->apply(true);

    expect($fulbright->fresh()->scope)->toBe(LocationScope::LuarNegeri)
        ->and($checked->fresh()->scope)->toBe(LocationScope::DalamNegeri)
        ->and($lpdp->fresh()->scope)->toBeNull()
        ->and(collect($result['changed'])->pluck('id')->all())->toEqualCanonicalizing([$fulbright->id, $lpdp->id]);
});

it('reads the shipped audience file', function () {
    $result = app(ScholarshipAudienceServiceInterface::class)->apply(false);

    expect($result)->toHaveKeys(['changed', 'missing']);
});

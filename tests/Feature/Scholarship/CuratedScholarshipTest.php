<?php

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\ScholarshipKnowledge;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipStep;
use App\Support\FundingAmount;

/**
 * Hand-checked scholarship data (revisi 2026-12-09): `scholarships:apply-curated` writes the curated berkas, stages,
 * funding and limits as verified team data, so the AI research never replaces them, and never touches mentee
 * checklists.
 */
function curatedTarget(string $name = 'BSI Scholarship Unggulan', EducationLevel $level = EducationLevel::S1): Scholarship
{
    return Scholarship::factory()->infoOnly()->create([
        'scholarship_name' => $name,
        'level' => $level,
        'research_status' => 'done',
        'research_documents' => [['key' => 'old', 'name' => 'Berkas dari AI', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => 'https://example.org', 'source_quote' => 'x', 'verified' => false]],
    ]);
}

test('the curated file is valid and fits the columns', function () {
    $entries = app(CuratedScholarshipServiceInterface::class)->entries();

    expect(count($entries))->toBeGreaterThanOrEqual(40);

    foreach ($entries as $entry) {
        expect($entry['names'] ?? [])->not->toBeEmpty()
            ->and($entry['levels'] ?? [])->not->toBeEmpty()
            ->and(mb_strlen((string) ($entry['fields']['funding_summary'] ?? '')))->toBeLessThanOrEqual(120);

        foreach ($entry['levels'] as $level) {
            expect(EducationLevel::tryFrom($level))->not->toBeNull();
        }

        foreach ((array) ($entry['funding']['items'] ?? []) as $item) {
            expect($item['unit'] === null || isset(FundingAmount::UNITS[$item['unit']]))->toBeTrue();
        }
    }
});

test('a dry run only reports the match and writes nothing', function () {
    $scholarship = curatedTarget();

    $this->artisan('scholarships:apply-curated', ['--only' => ['bsi-unggulan']])
        ->expectsOutputToContain('[dry run] bsi-unggulan -> #'.$scholarship->id)
        ->assertSuccessful();

    expect($scholarship->fresh()->research_status)->toBe('done');
});

test('applying writes verified team data on every matching level and keeps mentee checklists', function () {
    $scholarship = curatedTarget();
    $d4 = curatedTarget('BSI Scholarship Unggulan', EducationLevel::D4);
    $other = curatedTarget('BSI Scholarship Unggulan Lama');
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'lainnya', 'title' => 'Langkah AI', 'source' => ScholarshipStep::SOURCE_AI]);
    $application = ScholarshipApplication::factory()->create(['scholarship_id' => $scholarship->id]);
    $application->checklistItems()->create(['label' => 'Berkas dari AI', 'is_done' => true, 'position' => 1]);

    $this->artisan('scholarships:apply-curated', ['--only' => ['bsi-unggulan'], '--apply' => true])->assertSuccessful();

    $scholarship->refresh();
    $documents = collect($scholarship->research_documents);

    expect($scholarship->research_status)->toBe(ScholarshipResearchServiceInterface::STATUS_ADMIN)
        ->and($scholarship->knowledge_status)->toBe(ScholarshipKnowledge::Learned)
        ->and($scholarship->eligibility_source)->toBe('admin')
        ->and($scholarship->funding_source)->toBe('admin')
        ->and($scholarship->sktm_require)->toBeTrue()
        ->and($documents->pluck('name'))->toContain('Scan rapor kelas 10-12')
        ->and($documents->pluck('name'))->not->toContain('Berkas dari AI')
        ->and($documents->every(fn (array $document): bool => $document['verified'] === true))->toBeTrue()
        ->and($scholarship->steps()->pluck('title'))->not->toContain('Langkah AI')
        ->and($scholarship->steps()->whereNull('verified_at')->exists())->toBeFalse()
        ->and($application->checklistItems()->where('label', 'Berkas dari AI')->value('is_done'))->toBeTrue()
        ->and($d4->fresh()->research_status)->toBe(ScholarshipResearchServiceInterface::STATUS_ADMIN)
        ->and($other->fresh()->research_status)->toBe('done');

    // Running it again replaces its own steps instead of treating them as the team's.
    $this->artisan('scholarships:apply-curated', ['--only' => ['bsi-unggulan'], '--apply' => true])
        ->doesntExpectOutputToContain('tahapan buatan tim sudah ada')
        ->assertSuccessful();

    expect($scholarship->steps()->count())->toBe(count(app(CuratedScholarshipServiceInterface::class)->entries(['bsi-unggulan'])[0]['stages']));
});

test('steps and a checklist the team wrote in the admin are kept', function () {
    $scholarship = curatedTarget();
    $scholarship->forceFill(['research_status' => ScholarshipResearchServiceInterface::STATUS_ADMIN])->save();
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'berkas', 'title' => 'Langkah tim', 'source' => ScholarshipStep::SOURCE_TEAM]);

    $this->artisan('scholarships:apply-curated', ['--only' => ['bsi-unggulan'], '--apply' => true])
        ->expectsOutputToContain('(tahapan buatan tim sudah ada, tidak diganti) (checklist buatan tim sudah ada')
        ->assertSuccessful();

    expect($scholarship->steps()->pluck('title')->all())->toBe(['Langkah tim'])
        ->and(collect($scholarship->fresh()->research_documents)->pluck('name')->all())->toBe(['Berkas dari AI'])
        // Funding is still written: the admin checklist does not cover it.
        ->and($scholarship->fresh()->funding_source)->toBe('admin');
});

test('the funding headline shows an exact total, a range, an item or only the funding type', function () {
    $exact = curatedTarget('Beasiswa Utama LPS (BUL)');
    $item = curatedTarget('Beasiswa Bank Indonesia');
    $range = curatedTarget('Beasiswa JAPFA untuk Anak Negeri', EducationLevel::SMA);

    $this->artisan('scholarships:apply-curated', ['--only' => ['lps', 'bank-indonesia', 'japfa'], '--apply' => true])->assertSuccessful();

    expect($exact->fresh()->fundingHeadline())->toMatchArray(['amount' => 'Rp18 juta', 'kind' => 'exact', 'year' => 2024])
        ->and($item->fresh()->fundingHeadline())->toMatchArray(['amount' => 'Rp1-1,5 juta per bulan', 'kind' => 'item'])
        ->and($range->fresh()->fundingHeadline())->toMatchArray(['amount' => '±Rp8-14 juta', 'kind' => 'range']);

    $type = Scholarship::factory()->create(['funding_type' => 'penuh']);

    expect($type->fundingHeadline())->toMatchArray(['amount' => null, 'kind' => 'type', 'label' => 'Pendanaan penuh']);
});

test('a curated registration window only replaces a missing or closed period', function () {
    $closed = curatedTarget('Chinese Government Scholarship (China-Indonesia)');
    $closed->forceFill(['closing_date' => '2026-02-14'])->save();
    $kept = curatedTarget('Chinese Government Scholarship (China-Indonesia)', EducationLevel::S2);
    $kept->forceFill(['level' => EducationLevel::S1, 'closing_date' => '2027-03-01'])->save();

    $this->travelTo('2026-12-09');
    $this->artisan('scholarships:apply-curated', ['--only' => ['chinese-government'], '--apply' => true])->assertSuccessful();

    expect($closed->fresh()->closing_date->toDateString())->toBe('2027-02-14')
        ->and($kept->fresh()->closing_date->toDateString())->toBe('2027-03-01');
});

test('Beasiswa Unggulan drops the CV and requires a recommendation letter without replacing the AI checklist', function () {
    // Keputusan Farhan 2026-12-10: BU asks for no CV and a required recommendation letter.
    $scholarship = curatedTarget('Beasiswa Unggulan');
    $scholarship->forceFill(['research_documents' => [
        ['key' => 'ktp', 'name' => 'KTP', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => 'https://example.org', 'source_quote' => 'KTP', 'verified' => false],
        ['key' => 'cv', 'name' => 'CV (Curriculum Vitae)', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => 'https://example.org', 'source_quote' => 'CV', 'verified' => false],
    ]])->save();

    $this->artisan('scholarships:apply-curated', ['--apply' => true, '--only' => ['beasiswa-unggulan']])->assertSuccessful();

    $documents = collect($scholarship->fresh()->research_documents);

    expect($documents->pluck('name')->all())->toBe(['KTP', 'Surat rekomendasi'])
        ->and($documents->firstWhere('name', 'Surat rekomendasi')['required'])->toBeTrue()
        ->and($documents->firstWhere('name', 'Surat rekomendasi')['verified'])->toBeTrue()
        ->and($scholarship->fresh()->requirement_tags)->toContain('rekomendasi');
});

<?php

use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\ScholarshipKnowledge;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipStep;

/**
 * Hand-checked scholarship data (revisi 2026-12-09): `scholarships:apply-curated` writes the curated berkas, stages
 * and limits, locks them from the AI research, and never touches mentee checklists.
 */
function curatedTarget(string $name = 'BSI Scholarship Unggulan'): Scholarship
{
    return Scholarship::factory()->infoOnly()->create([
        'scholarship_name' => $name,
        'level' => EducationLevel::S1,
        'research_status' => 'done',
        'research_documents' => [['key' => 'old', 'name' => 'Berkas dari AI', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => null, 'source_quote' => null]],
    ]);
}

test('a dry run only reports the match and writes nothing', function () {
    $scholarship = curatedTarget();

    $this->artisan('scholarships:apply-curated', ['--only' => ['bsi-unggulan']])
        ->expectsOutputToContain('[dry run] bsi-unggulan -> #'.$scholarship->id)
        ->assertSuccessful();

    expect($scholarship->fresh()->research_status)->toBe('done');
});

test('applying locks the curated data and replaces only the AI steps', function () {
    $scholarship = curatedTarget();
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'lainnya', 'title' => 'Langkah AI', 'source' => ScholarshipStep::SOURCE_AI]);
    $application = ScholarshipApplication::factory()->create(['scholarship_id' => $scholarship->id]);
    $application->checklistItems()->create(['label' => 'Berkas dari AI', 'is_done' => true, 'position' => 1]);

    $this->artisan('scholarships:apply-curated', ['--only' => ['bsi-unggulan'], '--apply' => true])->assertSuccessful();

    $scholarship->refresh();

    expect($scholarship->research_status)->toBe(ScholarshipResearchServiceInterface::STATUS_ADMIN)
        ->and($scholarship->knowledge_status)->toBe(ScholarshipKnowledge::Learned)
        ->and($scholarship->sktm_require)->toBeTrue()
        ->and($scholarship->min_semester)->toBe(1)
        ->and(collect($scholarship->research_documents)->pluck('name'))->toContain('Scan rapor kelas 10-12')
        ->and(collect($scholarship->research_documents)->pluck('name'))->not->toContain('Berkas dari AI')
        ->and($scholarship->steps()->pluck('source')->unique()->all())->toBe([ScholarshipStep::SOURCE_TEAM])
        ->and($scholarship->steps()->pluck('title'))->not->toContain('Langkah AI')
        ->and($application->checklistItems()->where('label', 'Berkas dari AI')->value('is_done'))->toBeTrue();

    // The AI research leaves an admin checklist alone.
    expect(app(ScholarshipResearchServiceInterface::class)->research($scholarship->fresh()))->toBeTrue()
        ->and($scholarship->fresh()->research_status)->toBe(ScholarshipResearchServiceInterface::STATUS_ADMIN);
});

test('steps the team already wrote are kept', function () {
    $scholarship = curatedTarget();
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'berkas', 'title' => 'Langkah tim', 'source' => ScholarshipStep::SOURCE_TEAM]);

    $this->artisan('scholarships:apply-curated', ['--only' => ['bsi-unggulan'], '--apply' => true])
        ->expectsOutputToContain('tahapan buatan tim sudah ada')
        ->assertSuccessful();

    expect($scholarship->steps()->pluck('title')->all())->toBe(['Langkah tim']);
});

test('a name that matches several scholarships is skipped unless an id picks one', function () {
    $first = curatedTarget('Beasiswa Utama LPS (BUL)');
    curatedTarget('Beasiswa LPS Angkatan Lama');

    $this->artisan('scholarships:apply-curated', ['--only' => ['lps'], '--apply' => true])
        ->expectsOutputToContain('2 beasiswa cocok')
        ->assertFailed();

    expect($first->fresh()->research_status)->toBe('done');

    $this->artisan('scholarships:apply-curated', ['--only' => ['lps'], '--id' => ['lps='.$first->id], '--apply' => true])->assertSuccessful();

    expect($first->fresh()->research_status)->toBe(ScholarshipResearchServiceInterface::STATUS_ADMIN);
});

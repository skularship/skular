<?php

use App\Ai\Agents\ScholarshipAnalysisAgent;
use App\Ai\AiConfiguration;
use App\Contracts\ScholarshipAnalysisServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Enums\AdminRole;
use App\Enums\EducationLevel;
use App\Enums\FundingType;
use App\Enums\ScholarshipKnowledge;
use App\Filament\Resources\Scholarships\Pages\EditScholarship;
use App\Livewire\Dashboard;
use App\Models\Scholarship;
use App\Models\ScholarshipStep;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

/**
 * Two admin stages per scholarship (revisi 2026-12-05): "Hanya informasi" scholarships are studied by the AI the
 * first time a mentee picks one (special steps saved straight away, shown the same as team steps), "Sudah
 * dipelajari" ones are never touched by the AI. Admin Product manages the catalog in /admin.
 */

/**
 * A fake structured analysis.
 *
 * @return array<string, mixed>
 */
function fakeAnalysis(): array
{
    return [
        'steps' => [
            ['kind' => 'berkas', 'title' => 'Siapkan surat rekomendasi', 'body' => 'Minta ke dosen pembimbing. Kasih waktu dua minggu.', 'example' => 'Surat dari dosen wali yang menyebut proyek risetmu.', 'timing' => 'Sebelum berkas ditutup'],
            ['kind' => 'wawancara', 'title' => 'Wawancara panel', 'body' => 'Panel tiga orang.', 'example' => 'Jawaban singkat dengan cerita.', 'timing' => ''],
            ['kind' => 'aneh', 'title' => '<b>Pengumuman</b>', 'body' => '', 'example' => '', 'timing' => ''],
        ],
        'requires_essay' => false,
        'requires_interview' => true,
        'requires_language_test' => false,
        'requirement_tags' => ['rekomendasi', 'wawancara', 'bukan-tag'],
    ];
}

beforeEach(function () {
    // The fallback agent (stages from general knowledge) is off by default since 2026-12-08; these tests cover it.
    config(['ai.scholarship_analysis.fallback_agent' => true]);
});

function pickScholarship(User $mentee, Scholarship $scholarship): void
{
    app(ScholarshipApplicationServiceInterface::class)->select($mentee, [$scholarship->id], $scholarship->id);
}

test('a picked "Hanya informasi" scholarship shows the waiting card, then the AI steps', function () {
    ScholarshipAnalysisAgent::fake([fakeAnalysis()])->preventStrayPrompts();
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->infoOnly()->forLevel(EducationLevel::S1)->create();
    pickScholarship($mentee, $scholarship);

    Livewire::actingAs($mentee)->test(Dashboard::class)
        ->assertSeeHtml('data-test="analysis-waiting"')
        ->assertSee('Lagi kepoin')
        ->call('analyzeScholarship')
        ->assertDispatched('small-win')
        ->assertDontSeeHtml('data-test="analysis-waiting"');

    $scholarship->refresh();
    $steps = $scholarship->steps()->get();

    expect($steps)->toHaveCount(3)
        ->and($steps->pluck('source')->unique()->all())->toBe([ScholarshipStep::SOURCE_AI])
        ->and($steps[2]->kind->value)->toBe('lainnya')
        ->and($steps[2]->title)->toBe('Pengumuman')
        ->and($scholarship->analysis_status)->toBe('done')
        ->and($scholarship->requires_essay)->toBeFalse()
        ->and($scholarship->requires_language_test)->toBeFalse()
        ->and($scholarship->requirement_tags)->toBe(['rekomendasi', 'wawancara'])
        ->and($scholarship->requirement_count)->toBe(2);

    ScholarshipAnalysisAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, $scholarship->scholarship_name));
});

test('without the fallback switch no stage is written from general knowledge', function () {
    config(['ai.scholarship_analysis.fallback_agent' => false]);
    ScholarshipAnalysisAgent::fake()->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create();
    $service = app(ScholarshipAnalysisServiceInterface::class);

    expect($service->analyze($scholarship))->toBeFalse()
        ->and($scholarship->refresh()->analysis_status)->toBe('unsourced')
        ->and($scholarship->steps()->count())->toBe(0)
        ->and($service->isPending($scholarship))->toBeFalse();

    ScholarshipAnalysisAgent::assertNeverPrompted();
});

test('a "Sudah dipelajari" scholarship is never sent to the AI', function () {
    ScholarshipAnalysisAgent::fake()->preventStrayPrompts();
    $scholarship = Scholarship::factory()->create(['knowledge_status' => ScholarshipKnowledge::Learned]);

    expect(app(ScholarshipAnalysisServiceInterface::class)->isPending($scholarship))->toBeFalse()
        ->and(app(ScholarshipAnalysisServiceInterface::class)->analyze($scholarship))->toBeFalse();

    ScholarshipAnalysisAgent::assertNeverPrompted();
});

test('a failed analysis is marked failed, keeps no steps and waits before retrying', function () {
    ScholarshipAnalysisAgent::fake([fn () => throw new RuntimeException('boom')])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create();
    $service = app(ScholarshipAnalysisServiceInterface::class);

    expect($service->analyze($scholarship))->toBeFalse();

    $scholarship->refresh();

    expect($scholarship->analysis_status)->toBe('failed')
        ->and($scholarship->steps()->count())->toBe(0)
        ->and($service->isPending($scholarship))->toBeFalse();

    $this->travel(11)->minutes();

    expect($service->isPending($scholarship->refresh()))->toBeTrue();
});

test('team-entered requirement tags are kept when the AI proposes others', function () {
    ScholarshipAnalysisAgent::fake([fakeAnalysis()])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['requirement_tags' => ['ielts']]);

    app(ScholarshipAnalysisServiceInterface::class)->analyze($scholarship);

    expect($scholarship->refresh()->requirement_tags)->toBe(['ielts']);
});

test('the analysis model comes from config and falls back to the default text model', function () {
    config(['ai.providers.openrouter.models.text.analysis' => null]);
    expect(AiConfiguration::analysisModel())->toBe(AiConfiguration::textModel());

    config(['ai.providers.openrouter.models.text.analysis' => 'tim/model-analisa']);
    expect(AiConfiguration::analysisModel())->toBe('tim/model-analisa');
});

test('marking a scholarship as learned turns the AI steps into team steps', function () {
    (new RoleSeeder)->run();
    $admin = User::factory()->create();
    $admin->assignRole(AdminRole::AdminProduct->value);
    $scholarship = Scholarship::factory()->infoOnly()->create();
    ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => 1, 'kind' => 'berkas', 'title' => 'Dari AI', 'source' => ScholarshipStep::SOURCE_AI]);

    Livewire::actingAs($admin)->test(EditScholarship::class, ['record' => $scholarship->getRouteKey()])
        ->callAction('markScholarshipLearned');

    $scholarship->refresh();

    expect($scholarship->knowledge_status)->toBe(ScholarshipKnowledge::Learned)
        ->and($scholarship->learned_at)->not->toBeNull()
        ->and($scholarship->steps()->value('source'))->toBe(ScholarshipStep::SOURCE_TEAM);
});

test('admin product manages scholarships in the panel but cannot delete them', function () {
    (new RoleSeeder)->run();
    $admin = User::factory()->create();
    $admin->assignRole(AdminRole::AdminProduct->value);
    $scholarship = Scholarship::factory()->create(['funding_type' => FundingType::Penuh, 'funding_summary' => 'Kuliah gratis + uang saku']);

    $this->actingAs($admin)->get('/admin/scholarships')->assertOk()->assertSee($scholarship->scholarship_name);
    $this->actingAs($admin)->get('/admin/scholarships/'.$scholarship->id.'/edit')->assertOk()->assertSee('Tahapan khusus');

    expect($admin->can('delete', $scholarship))->toBeFalse()
        ->and($admin->can('update', $scholarship))->toBeTrue();
});

test('the requirement count follows the tags, SKTM, GPA and age', function () {
    $scholarship = Scholarship::factory()->create([
        'requirement_tags' => ['ielts', 'esai', 'ielts'],
        'sktm_require' => true,
        'minimum_value' => 3.0,
        'maximum_age' => null,
    ]);

    expect($scholarship->requirement_count)->toBe(4)
        ->and(FundingType::fromLegacyScope('Tunjangan saja'))->toBe(FundingType::Tunjangan);
});

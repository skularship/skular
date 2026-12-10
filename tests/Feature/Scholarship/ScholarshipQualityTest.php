<?php

use App\Ai\Agents\ScholarshipResearchAgent;
use App\Contracts\ScholarshipAnalysisServiceInterface;
use App\Contracts\ScholarshipQualityServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\AdminRole;
use App\Enums\EducationLevel;
use App\Enums\ReportStatus;
use App\Enums\ScholarshipKnowledge;
use App\Enums\SupportTicketCategory;
use App\Filament\Resources\Scholarships\Pages\ListScholarships;
use App\Models\Scholarship;
use App\Models\ScholarshipInfoReport;
use App\Models\ScholarshipQualityRating;
use App\Models\ScholarshipStep;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * Rating kualitas data beasiswa (keputusan Farhan 2026-12-10): curated rows get an automatic rating, admins rate after
 * checking (5 only by Admin Product), 3+ locks the data from the AI, 1-2 lets the AI research it again, and mentee
 * reports after the rating put a "!" on it.
 */
beforeEach(function () {
    (new RoleSeeder)->run();
});

function qualityAdmin(AdminRole $role = AdminRole::AdminProduct): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole($role->value);

    return $user;
}

function quality(): ScholarshipQualityServiceInterface
{
    return app(ScholarshipQualityServiceInterface::class);
}

function curatedQualityTarget(): Scholarship
{
    return Scholarship::factory()->infoOnly()->create([
        'scholarship_name' => 'BSI Scholarship Unggulan',
        'level' => EducationLevel::S1,
        'research_status' => 'done',
    ]);
}

test('curated rows get their rating from the confidence, and --rate-only writes nothing else', function () {
    $scholarship = curatedQualityTarget();

    $this->artisan('scholarships:apply-curated', ['--only' => ['bsi-unggulan'], '--apply' => true, '--rate-only' => true])->assertSuccessful();

    $scholarship->refresh();

    expect($scholarship->quality_rating)->toBe(4)
        ->and($scholarship->quality_source)->toBe(ScholarshipQualityServiceInterface::SOURCE_CURATED)
        ->and($scholarship->research_status)->toBe('done')
        ->and($scholarship->knowledge_status)->toBe(ScholarshipKnowledge::Info)
        ->and(ScholarshipQualityRating::query()->where('scholarship_id', $scholarship->id)->count())->toBe(1);

    // The same curated rating is not logged twice.
    $this->artisan('scholarships:apply-curated', ['--only' => ['bsi-unggulan'], '--apply' => true])->assertSuccessful();

    expect($scholarship->fresh()->research_status)->toBe(ScholarshipResearchServiceInterface::STATUS_ADMIN)
        ->and(ScholarshipQualityRating::query()->where('scholarship_id', $scholarship->id)->count())->toBe(1);
});

test('the curated installer leaves a scholarship an admin rated as it is', function () {
    $scholarship = curatedQualityTarget();
    quality()->rate($scholarship, qualityAdmin(), 4, 'Sudah dicek ke situs resmi.');

    $this->artisan('scholarships:apply-curated', ['--only' => ['bsi-unggulan'], '--apply' => true])
        ->expectsOutputToContain('sudah dirating admin, tidak diubah')
        ->assertSuccessful();

    $scholarship->refresh();

    expect($scholarship->research_status)->toBe('done')
        ->and($scholarship->steps()->count())->toBe(0)
        ->and($scholarship->quality_rating)->toBe(4)
        ->and($scholarship->quality_source)->toBe(ScholarshipQualityServiceInterface::SOURCE_ADMIN);
});

test('an admin rating of 3 or more locks the data from the AI research and analysis', function () {
    ScholarshipResearchAgent::fake([])->preventStrayPrompts();
    $scholarship = Scholarship::factory()->infoOnly()->create(['link' => 'https://93.184.215.14/beasiswa', 'research_status' => null]);
    $research = app(ScholarshipResearchServiceInterface::class);

    expect($research->needsResearch($scholarship))->toBeTrue();

    quality()->rate($scholarship, qualityAdmin(AdminRole::CoAdmin), 3);
    $scholarship->refresh();

    expect($scholarship->qualityLocked())->toBeTrue()
        ->and($research->needsResearch($scholarship))->toBeFalse()
        ->and($research->canRefresh($scholarship, User::factory()->create()))->toBeFalse()
        ->and($research->research($scholarship, force: true, deep: true))->toBeFalse()
        ->and($scholarship->fresh()->research_status)->toBeNull()
        ->and(app(ScholarshipAnalysisServiceInterface::class)->isPending($scholarship))->toBeFalse();
});

test('a low admin rating needs a note, opens the team locks and queues the AI research first', function () {
    $admin = qualityAdmin();
    $scholarship = curatedQualityTarget();
    $scholarship->forceFill(['link' => 'https://93.184.215.14/bsi', 'deep_researched_at' => now(), 'status' => 'active'])->save();
    $this->artisan('scholarships:apply-curated', ['--only' => ['bsi-unggulan'], '--apply' => true])->assertSuccessful();
    $locked = Scholarship::factory()->create(['link' => 'https://93.184.215.14/lain', 'deep_researched_at' => null, 'status' => 'active']);
    quality()->rate($locked, $admin, 5);

    expect(fn () => quality()->rate($scholarship, $admin, 2))->toThrow(ValidationException::class);

    quality()->rate($scholarship, $admin, 2, 'Tahapan seleksi tahun ini berubah.');
    $scholarship->refresh();

    expect($scholarship->qualityReopened())->toBeTrue()
        ->and($scholarship->research_status)->toBe('done')
        ->and($scholarship->eligibility_source)->toBe('ai')
        ->and($scholarship->eligibility_checked_at)->toBeNull()
        ->and($scholarship->funding_source)->toBe('ai')
        ->and($scholarship->knowledge_status)->toBe(ScholarshipKnowledge::Info)
        ->and($scholarship->deep_researched_at)->toBeNull()
        ->and(collect($scholarship->research_documents)->every(fn (array $document): bool => $document['verified'] === false))->toBeTrue()
        ->and($scholarship->steps()->where('source', ScholarshipStep::SOURCE_TEAM)->exists())->toBeFalse()
        ->and($scholarship->steps()->exists())->toBeTrue()
        ->and(ScholarshipQualityRating::query()->where('scholarship_id', $scholarship->id)->latest('id')->value('note'))->toBe('Tahapan seleksi tahun ini berubah.');

    $this->mock(ScholarshipResearchServiceInterface::class)
        ->shouldReceive('research')
        ->once()
        ->withArgs(fn (Scholarship $picked): bool => $picked->id === $scholarship->id)
        ->andReturn(false);

    $this->artisan('scholarships:research', ['--limit' => 5])->assertSuccessful();
});

test('only Admin Product and Super Admin give the top rating', function () {
    $scholarship = Scholarship::factory()->create();

    expect(fn () => quality()->rate($scholarship, qualityAdmin(AdminRole::CoAdmin), 5))->toThrow(AuthorizationException::class)
        ->and(fn () => quality()->rate($scholarship, qualityAdmin(AdminRole::StaffModul), 3))->toThrow(AuthorizationException::class);

    quality()->rate($scholarship, qualityAdmin(), 5);

    expect($scholarship->fresh()->quality_rating)->toBe(5);
});

test('mentee reports after the rating question it until an admin rates again', function () {
    $scholarship = Scholarship::factory()->create();
    $admin = qualityAdmin();

    // Before any admin rating, open reports count.
    ScholarshipInfoReport::factory()->create(['scholarship_id' => $scholarship->id, 'created_at' => now()->subDays(3)]);
    expect(quality()->reportsSince($scholarship)['total'])->toBe(1);

    $this->travel(1)->minutes();
    quality()->rate($scholarship, $admin, 4);
    expect(quality()->reportsSince($scholarship->fresh())['total'])->toBe(0);

    $this->travel(1)->minutes();
    ScholarshipInfoReport::factory()->create(['scholarship_id' => $scholarship->id]);
    ScholarshipInfoReport::factory()->reviewed(ReportStatus::Rejected)->create(['scholarship_id' => $scholarship->id]);
    SupportTicket::factory()->create(['category' => SupportTicketCategory::Confusing, 'evidence' => ['scholarship_id' => $scholarship->id, 'step' => 'berkas']]);
    SupportTicket::factory()->create(['category' => SupportTicketCategory::Bug, 'evidence' => ['scholarship_id' => $scholarship->id]]);
    $other = Scholarship::factory()->create();
    SupportTicket::factory()->create(['category' => SupportTicketCategory::Scholarship, 'evidence' => ['scholarship_id' => $other->id]]);
    $quiet = Scholarship::factory()->create();

    expect(quality()->reportsSince($scholarship->fresh()))->toBe(['info' => 1, 'tickets' => 1, 'total' => 2])
        ->and(quality()->recentReports($scholarship->fresh()))->toHaveCount(2);

    Livewire::actingAs($admin)->test(ListScholarships::class)
        ->filterTable('quality_questioned')
        ->assertCanSeeTableRecords([$scholarship, $other])
        ->assertCanNotSeeTableRecords([$quiet])
        ->assertSee('2 laporan sejak rating');

    $this->travel(1)->minutes();
    quality()->rate($scholarship->fresh(), $admin, 4);

    expect(quality()->reportsSince($scholarship->fresh())['total'])->toBe(0)
        ->and(ScholarshipQualityRating::query()->where('scholarship_id', $scholarship->id)->latest('id')->value('reports_count'))->toBe(2);
});

test('an admin rates a scholarship from the admin table', function () {
    $scholarship = Scholarship::factory()->create();
    $admin = qualityAdmin();

    Livewire::actingAs($admin)->test(ListScholarships::class)
        ->assertSee('Belum dirating')
        ->callAction(TestAction::make('rateScholarshipQuality')->table($scholarship), ['rating' => '4', 'note' => 'Cocok dengan booklet 2026.'])
        ->assertHasNoActionErrors();

    $scholarship->refresh();

    expect($scholarship->quality_rating)->toBe(4)
        ->and($scholarship->quality_rated_by)->toBe($admin->id)
        ->and($scholarship->quality_note)->toBe('Cocok dengan booklet 2026.');
});

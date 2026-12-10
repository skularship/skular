<?php

use App\Contracts\TeamDashboardServiceInterface;
use App\Enums\AdminRole;
use App\Enums\ReportedField;
use App\Enums\ReportStatus;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\AiHealth;
use App\Filament\Widgets\IssueBoard;
use App\Filament\Widgets\MenteeBehavior;
use App\Filament\Widgets\ProfileInsight;
use App\Filament\Widgets\QcQueue;
use App\Filament\Widgets\ScholarshipStepCompletion;
use App\Filament\Widgets\StepHealth;
use App\Filament\Widgets\WeeklyInsight;
use App\Models\LiveMentorMessage;
use App\Models\Scholarship;
use App\Models\ScholarshipInfoReport;
use App\Models\ScholarshipStep;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Navigation\NavigationGroup;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/**
 * P2 2026-12-08 (objektif 6): one dashboard, three views (CEO, Teknis, Konten & QC) with the default by role.
 */
function roleAdmin(AdminRole $role): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::findOrCreate($role->value, 'web'));

    return $user;
}

test('the CEO opens on the CEO view and can switch to Teknis and Konten', function () {
    $this->actingAs(roleAdmin(AdminRole::SuperAdmin));

    $page = Livewire::test(Dashboard::class);
    expect($page->instance()->currentView())->toBe('ceo')
        ->and($page->instance()->getWidgets())->toContain(WeeklyInsight::class, StepHealth::class);

    $page->set('tampilan', 'teknis');
    expect($page->instance()->getWidgets())->toContain(AiHealth::class);

    $page->set('tampilan', 'konten');
    expect($page->instance()->getWidgets())->toContain(QcQueue::class);
});

test('Admin Product lands on Konten and cannot open the CEO or Teknis view', function () {
    $this->actingAs(roleAdmin(AdminRole::AdminProduct));

    $page = Livewire::test(Dashboard::class, ['tampilan' => 'teknis']);

    expect($page->instance()->currentView())->toBe('konten')
        ->and($page->instance()->getWidgets())->not->toContain(AiHealth::class, WeeklyInsight::class);
});

test('the QC queue counts unchecked AI stages and berkas and lists the most chosen scholarship first', function () {
    $popular = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Ramai', 'research_documents' => [
        ['key' => 'ktp', 'name' => 'KTP', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => 'https://x.test', 'verified' => false],
        ['key' => 'kk', 'name' => 'KK', 'detail' => null, 'required' => true, 'example' => null, 'source_url' => 'https://x.test', 'verified' => true],
    ]]);
    $quiet = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Sepi']);
    $step = fn (Scholarship $scholarship, int $position, mixed $verified_at) => ScholarshipStep::query()->create(['scholarship_id' => $scholarship->id, 'position' => $position, 'kind' => 'wawancara', 'title' => 'Wawancara', 'source' => ScholarshipStep::SOURCE_AI, 'verified_at' => $verified_at]);
    $step($popular, 1, null);
    $step($quiet, 1, null);
    $step($quiet, 2, now());
    User::factory()->count(2)->create()->each(fn (User $user) => $user->scholarshipApplications()->create(['scholarship_id' => $popular->id]));
    ScholarshipInfoReport::query()->create(['scholarship_id' => $quiet->id, 'field' => ReportedField::cases()[0], 'suggested_value' => 'x', 'status' => ReportStatus::New]);

    $queue = app(TeamDashboardServiceInterface::class)->qcQueue();

    expect($queue['steps_unverified'])->toBe(2)
        ->and($queue['documents_unverified'])->toBe(1)
        ->and($queue['reports_open'])->toBe(1)
        ->and($queue['popular'][0]['name'])->toBe('Beasiswa Ramai')
        ->and($queue['popular'][0]['chosen'])->toBe(2);
});

test('AI failures of the last day are counted per feature', function () {
    $mentee = User::factory()->create();
    LiveMentorMessage::query()->create(['user_id' => $mentee->id, 'session_uuid' => (string) str()->uuid(), 'context_type' => 'page', 'question_chars' => 10, 'answer_chars' => 0, 'cost' => 1, 'status' => LiveMentorMessage::STATUS_FAILED, 'coin_reference' => 'live_mentor:a']);
    LiveMentorMessage::query()->create(['user_id' => $mentee->id, 'session_uuid' => (string) str()->uuid(), 'context_type' => 'page', 'question_chars' => 10, 'answer_chars' => 10, 'cost' => 1, 'status' => LiveMentorMessage::STATUS_ANSWERED, 'coin_reference' => 'live_mentor:b']);
    Scholarship::factory()->create(['research_status' => 'processing', 'research_started_at' => now()->subHours(3)]);

    $ai = app(TeamDashboardServiceInterface::class)->aiFailures();

    expect($ai['live_mentor_failed'])->toBe(1)
        ->and($ai['live_mentor_total'])->toBe(2)
        ->and($ai['research_processing_stuck'])->toBe(1);
});

/**
 * Keputusan Farhan 2026-12-08 "menu ikut tampilan": the left menu only shows the groups of the current view.
 *
 * @return list<string>
 */
function adminMenuGroups(): array
{
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    app()->forgetScopedInstances();

    return array_values(array_filter(array_map(
        fn (NavigationGroup $group): ?string => $group->getLabel(),
        Filament\Facades\Filament::getNavigation(),
    )));
}

test('the left menu follows the dashboard view and Super Admin can still open every menu', function () {
    $this->actingAs(roleAdmin(AdminRole::SuperAdmin));

    $this->get('/admin?tampilan=ceo')->assertOk();
    expect(adminMenuGroups())->toContain('Toko & Diamond')->not->toContain('Latihan', 'Administrasi Sistem');

    $this->get('/admin?tampilan=konten')->assertOk();
    expect(adminMenuGroups())->toContain('Beasiswa', 'Latihan')->not->toContain('Administrasi Sistem', 'Toko & Diamond');

    $this->get('/admin?menu=semua')->assertOk()->assertSee('Menu ringkas');
    expect(adminMenuGroups())->toContain('Beasiswa', 'Administrasi Sistem', 'Toko & Diamond');
});

test('Admin Product keeps the menu its permissions give, without the Super Admin switch', function () {
    $this->seed(RoleSeeder::class);
    $this->actingAs(roleAdmin(AdminRole::AdminProduct));

    $this->get('/admin?menu=semua')->assertOk()->assertDontSee('Menu ringkas');
    expect(adminMenuGroups())->toContain('Beasiswa', 'Toko & Diamond');
});

test('the CEO view starts simple and opens the full analysis on request', function () {
    $this->actingAs(roleAdmin(AdminRole::SuperAdmin));

    // Revisi 2026-12-10: Perilaku and Keluhan & kebutuhan stay on the short view too; the full one adds the rest.
    $page = Livewire::test(Dashboard::class);
    expect($page->instance()->getWidgets())->toContain(MenteeBehavior::class, IssueBoard::class)
        ->not->toContain(ScholarshipStepCompletion::class, ProfileInsight::class);
    $page->assertSeeHtml('data-test="dashboard-toggle-full"')->assertSeeHtml('data-test="dashboard-open-scholarships"');

    $page->set('full', true);
    expect($page->instance()->getWidgets())->toContain(ScholarshipStepCompletion::class, ProfileInsight::class, WeeklyInsight::class);
});

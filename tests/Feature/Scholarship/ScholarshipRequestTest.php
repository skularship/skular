<?php

use App\Enums\AdminRole;
use App\Enums\ReportStatus;
use App\Filament\Resources\ScholarshipRequests\Pages\ListScholarshipRequests;
use App\Filament\Resources\ScholarshipRequests\ScholarshipRequestResource;
use App\Livewire\Scholarships\Index;
use App\Livewire\Scholarships\MissingRequest;
use App\Models\Scholarship;
use App\Models\ScholarshipRequest;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/**
 * "Beasiswa yang kamu cari tidak ada?" (revisi 2026-12-10, Farhan): searching mentees ask the team to add a
 * scholarship; admins see how many asked for the same name and decide for the whole group.
 */
test('a search with no result offers the request form prefilled with the search', function () {
    Livewire::actingAs(User::factory()->profiled()->create())
        ->test(Index::class)
        ->set('search', 'Beasiswa Zzz Tidak Ada')
        ->assertSeeHtml('data-test="missing-request"')
        ->assertSeeLivewire(MissingRequest::class);
});

test('a mentee sends a request once per name and the daily limit holds', function () {
    $mentee = User::factory()->profiled()->create();

    Livewire::actingAs($mentee)
        ->test(MissingRequest::class, ['search' => 'beasiswa  zeta'])
        ->assertSet('name', 'beasiswa  zeta')
        ->set('link', 'https://contoh.example/zeta')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    Livewire::actingAs($mentee)
        ->test(MissingRequest::class, ['search' => 'Beasiswa Zeta'])
        ->call('send')
        ->assertSet('sent', true);

    expect(ScholarshipRequest::query()->count())->toBe(1)
        ->and(ScholarshipRequest::query()->first()?->name_key)->toBe('beasiswa zeta');

    ScholarshipRequest::factory()->count(4)->for($mentee)->create();

    Livewire::actingAs($mentee)
        ->test(MissingRequest::class, ['search' => 'Beasiswa Baru Lagi'])
        ->call('send')
        ->assertHasErrors('name')
        ->assertSet('sent', false);
});

test('an empty name or a bad link is refused', function () {
    Livewire::actingAs(User::factory()->profiled()->create())
        ->test(MissingRequest::class)
        ->set('name', '')
        ->set('link', 'javascript:alert(1)')
        ->call('send')
        ->assertHasErrors(['name', 'link']);

    expect(ScholarshipRequest::query()->count())->toBe(0);
});

test('an admin sees the demand and accepts every open request with the same name', function () {
    (new RoleSeeder)->run();
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(Role::findByName(AdminRole::CoAdmin->value, 'web'));
    $scholarship = Scholarship::factory()->create();

    $first = ScholarshipRequest::factory()->create(['name' => 'Beasiswa Omega', 'name_key' => 'beasiswa omega']);
    $second = ScholarshipRequest::factory()->create(['name' => 'beasiswa omega', 'name_key' => 'beasiswa omega']);
    $other = ScholarshipRequest::factory()->create();

    $this->actingAs($admin)->get(ScholarshipRequestResource::getUrl('index'))->assertOk();

    Livewire::actingAs($admin)
        ->test(ListScholarshipRequests::class)
        ->assertCanSeeTableRecords([$first, $second, $other])
        ->callAction(TestAction::make('accept')->table($first), ['scholarship_id' => $scholarship->id, 'admin_note' => 'Sudah masuk.'])
        ->assertHasNoActionErrors();

    expect($first->refresh()->status)->toBe(ReportStatus::Accepted)
        ->and($second->refresh()->status)->toBe(ReportStatus::Accepted)
        ->and($second->scholarship_id)->toBe($scholarship->id)
        ->and($other->refresh()->status)->toBe(ReportStatus::New);
});

test('a mentee cannot open the admin list', function () {
    $this->actingAs(User::factory()->profiled()->create())
        ->get(ScholarshipRequestResource::getUrl('index'))
        ->assertForbidden();
});

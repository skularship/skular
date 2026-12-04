<?php

use App\Enums\AdminRole;
use App\Filament\Resources\GameStatements\GameStatementResource;
use App\Filament\Resources\GameStatements\Pages\ListGameStatements;
use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Widgets\JourneyProgress;
use App\Livewire\Game\Index as GameIndex;
use App\Models\GameStatement;
use App\Models\JourneyExperience;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Create a co-admin with the given permissions.
 *
 * @param  array<int, string>  $permissions
 */
function contentToolsAdmin(array $permissions): User
{
    $role = Role::findOrCreate(AdminRole::CoAdmin->value, 'web');

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role->syncPermissions($permissions);

    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole($role);

    return $user;
}

test('a testimonial cannot be saved without the owner permission', function () {
    $admin = contentToolsAdmin(['ViewAny:Testimonial', 'View:Testimonial', 'Create:Testimonial', 'Update:Testimonial']);

    $this->actingAs($admin)->get(TestimonialResource::getUrl('index'))->assertOk();

    Livewire::actingAs($admin)
        ->test(CreateTestimonial::class)
        ->fillForm(['name' => 'Nadia', 'quote' => 'Checklist berkasnya membantu.', 'has_permission' => false])
        ->call('create')
        ->assertHasFormErrors(['has_permission']);

    Livewire::actingAs($admin)
        ->test(CreateTestimonial::class)
        ->fillForm(['name' => 'Nadia', 'quote' => 'Checklist berkasnya membantu.', 'has_permission' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('testimonials', ['name' => 'Nadia', 'has_permission' => true]);
});

test('the game keeps the built-in statements until enough admin statements are active', function () {
    config(['game.min_statements' => 3]);
    GameStatement::factory()->count(2)->create();

    $built_in = (string) config('game.statements.0.text');

    Livewire::actingAs(User::factory()->profiled()->create())
        ->test(GameIndex::class)
        ->assertSee($built_in, false);

    GameStatement::factory()->create(['text' => 'Pernyataan dari admin yang baru.']);

    Livewire::actingAs(User::factory()->profiled()->create())
        ->test(GameIndex::class)
        ->assertSee('Pernyataan dari admin yang baru.', false)
        ->assertDontSee($built_in, false);
});

test('admins copy the built-in game statements once', function () {
    $admin = contentToolsAdmin(['ViewAny:GameStatement', 'View:GameStatement', 'Create:GameStatement', 'Update:GameStatement']);

    $this->actingAs($admin)->get(GameStatementResource::getUrl('index'))->assertOk();

    Livewire::actingAs($admin)->test(ListGameStatements::class)->callAction(TestAction::make('importDefaults'));
    $count = GameStatement::query()->count();

    Livewire::actingAs($admin)->test(ListGameStatements::class)->callAction(TestAction::make('importDefaults'));

    expect($count)->toBe(count((array) config('game.statements')))
        ->and(GameStatement::query()->count())->toBe($count);
});

test('the Progres Daftar widget counts mentees per step without showing their text', function () {
    $admin = contentToolsAdmin(['ViewAny:User']);
    JourneyExperience::factory()->create(['situation' => 'Situasi rahasia', 'task' => 'Tugas', 'action' => 'Aksi', 'is_champion' => true]);

    Livewire::actingAs($admin)
        ->test(JourneyProgress::class)
        ->assertSee('Progres Daftar mentee')
        ->assertSee('Menulis 1 pengalaman')
        ->assertSee('Sudah pilih jagoan')
        ->assertDontSee('Situasi rahasia');
});

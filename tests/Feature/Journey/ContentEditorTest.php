<?php

use App\Contracts\ContentOverrideServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Resources\ContentChangeLogs\Pages\ListContentChangeLogs;
use App\Livewire\AdminProduct\ContentEditor;
use App\Models\ContentChangeLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/**
 * Admin Product edits mentee texts in place (pencil + side panel), changes
 * publish at once and are logged; only Super Admin sees the history and can
 * restore a previous version. Mentees never see a pencil.
 */
function userWithRole(AdminRole $role): User
{
    $user = User::factory()->profiled()->create();
    $user->assignRole(Role::findOrCreate($role->value, 'web'));

    return $user;
}

function editorToken(string $key, string $default): string
{
    return encrypt(['key' => $key, 'default' => $default, 'label' => 'Judul uji', 'page' => 'journey.index', 'multiline' => false]);
}

test('mentees never see the pencil or the editor', function () {
    $mentee = User::factory()->profiled()->create();

    $this->actingAs($mentee)
        ->withSession(['content_edit_mode' => true])
        ->get(route('journey.index'))
        ->assertOk()
        ->assertDontSeeHtml('data-test="edit-pencil"')
        ->assertDontSee('Mode edit konten');

    expect(fn () => app(ContentOverrideServiceInterface::class)->saveText($mentee, 'ui:journey.index.title', 'Diretas', 'Peta pengalamanku', null, null))
        ->toThrow(AuthorizationException::class);

    Livewire::actingAs($mentee)->test(ContentEditor::class)
        ->call('openEditor', editorToken('ui:journey.index.title', 'Peta pengalamanku'))
        ->assertForbidden();
});

test('admin product edits a text in place and it shows right away', function () {
    $editor = userWithRole(AdminRole::AdminProduct);

    $this->actingAs($editor)
        ->withSession(['content_edit_mode' => true])
        ->get(route('journey.index'))
        ->assertOk()
        ->assertSeeHtml('data-test="edit-pencil"');

    Livewire::actingAs($editor)->test(ContentEditor::class)
        ->call('openEditor', editorToken('ui:journey.index.title', 'Peta pengalamanku'))
        ->assertSet('open', true)
        ->assertSet('value', 'Peta pengalamanku')
        ->set('value', 'Cerita-cerita kamu')
        ->call('save');

    $this->actingAs(User::factory()->profiled()->create())
        ->get(route('journey.index'))
        ->assertSee('Cerita-cerita kamu')
        ->assertDontSee('Peta pengalamanku');

    $log = ContentChangeLog::query()->sole();

    expect($log->user_id)->toBe($editor->id)
        ->and($log->before['text'])->toBe('Peta pengalamanku')
        ->and($log->after['text'])->toBe('Cerita-cerita kamu');
});

test('a forged token cannot open the editor', function () {
    $editor = userWithRole(AdminRole::AdminProduct);

    Livewire::actingAs($editor)->test(ContentEditor::class)
        ->call('openEditor', 'bukan-token')
        ->assertSet('open', false);
});

test('only super admin can restore a previous version', function () {
    $editor = userWithRole(AdminRole::AdminProduct);
    $super = userWithRole(AdminRole::SuperAdmin);
    $overrides = app(ContentOverrideServiceInterface::class);

    $log = $overrides->saveText($editor, 'ui:journey.index.title', 'Versi baru', 'Peta pengalamanku', 'journey.index', 'Judul');

    expect(fn () => $overrides->revert($editor, $log))->toThrow(AuthorizationException::class);

    $overrides->revert($super, $log);

    expect(app(ContentOverrideServiceInterface::class)->get('ui:journey.index.title', 'Peta pengalamanku'))->toBe('Peta pengalamanku')
        ->and($log->fresh()?->reverted_at)->not->toBeNull()
        ->and(ContentChangeLog::query()->count())->toBe(2);
});

test('the content history is for super admin only', function () {
    $super = userWithRole(AdminRole::SuperAdmin);
    $co_admin = userWithRole(AdminRole::CoAdmin);
    $editor = userWithRole(AdminRole::AdminProduct);
    $log = app(ContentOverrideServiceInterface::class)->saveText($editor, 'ui:journey.index.title', 'Versi baru', 'Peta pengalamanku', 'journey.index', 'Judul');

    $this->actingAs($super)->get('/admin/content-change-logs')->assertOk()->assertSee('Versi baru');
    $this->actingAs($co_admin)->get('/admin/content-change-logs')->assertForbidden();
    $this->actingAs($editor)->get('/admin/content-change-logs')->assertForbidden();

    Livewire::actingAs($super)->test(ListContentChangeLogs::class)
        ->callTableAction('revert', $log);

    expect($log->fresh()?->reverted_at)->not->toBeNull();
});

<?php

use App\Contracts\AdminSearchServiceInterface;
use App\Contracts\SiteSettingServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Pages\SiteSettings;
use App\Livewire\Admin\QuickSearch;
use App\Models\Scholarship;
use App\Models\SiteSettingChange;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    SiteSettingChange::query()->delete();
});

function quickSearchAdmin(AdminRole $role): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole($role->value);

    return $user;
}

test('cari cepat finds settings, menus, and scholarships the admin may open', function () {
    $admin = quickSearchAdmin(AdminRole::AdminProduct);
    Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Cari Cepat Uji']);
    $this->actingAs($admin);

    $settings = app(AdminSearchServiceInterface::class)->search($admin, 'nyawa game');
    $scholarships = app(AdminSearchServiceInterface::class)->search($admin, 'cari cepat uji');
    $menus = app(AdminSearchServiceInterface::class)->search($admin, 'pengaturan situs');

    expect(collect($settings)->pluck('kind'))->toContain('Pengaturan')
        ->and($settings[0]['url'])->toContain('tab=game')->toContain('#setting-')
        ->and(collect($scholarships)->pluck('label'))->toContain('Beasiswa Cari Cepat Uji')
        ->and(collect($menus)->where('kind', 'Menu')->pluck('label'))->toContain('Pengaturan Situs')
        ->and(app(AdminSearchServiceInterface::class)->search($admin, 'x'))->toBe([]);
});

test('settings stay out of the results for admins without Pengaturan Situs', function () {
    $admin = quickSearchAdmin(AdminRole::AdminProduct);
    $outsider = User::factory()->create(['email_verified_at' => now()]);

    expect(collect(app(AdminSearchServiceInterface::class)->search($outsider, 'voucher'))->where('kind', 'Pengaturan'))->toBeEmpty()
        ->and(collect(app(AdminSearchServiceInterface::class)->search($admin, 'voucher'))->where('kind', 'Pengaturan'))->not->toBeEmpty();
});

test('a setting changed by another admin gets a red dot until the page is opened, then amber', function () {
    $editor = quickSearchAdmin(AdminRole::AdminProduct);
    $viewer = quickSearchAdmin(AdminRole::SuperAdmin);
    $settings = app(SiteSettingServiceInterface::class);
    $settings->save($editor, ['game.hearts' => 5]);
    $this->actingAs($viewer);

    $dotOf = fn (): ?string => collect(app(AdminSearchServiceInterface::class)->search($viewer->fresh(), 'nyawa'))->firstWhere('kind', 'Pengaturan')['dot'] ?? null;

    expect($settings->unseenKeys($viewer))->toBe(['game.hearts'])
        ->and($settings->unseenKeys($editor))->toBe([])
        ->and(SiteSettings::getNavigationBadge())->toBe('1')
        ->and($dotOf())->toBe('red');

    Livewire::test(SiteSettings::class)->assertSeeHtml('data-test="setting-dot"');

    expect($settings->unseenKeys($viewer->fresh()))->toBe([])
        ->and($dotOf())->toBe('amber');
});

test('the quick search button renders in the admin panel and returns results', function () {
    $admin = quickSearchAdmin(AdminRole::SuperAdmin);

    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('data-test="admin-quick-search"', false);

    Livewire::actingAs($admin)->test(QuickSearch::class)
        ->set('query', 'pengaturan situs')
        ->assertSee('Pengaturan Situs')
        ->assertSeeHtml('data-test="admin-quick-search-results"');
});

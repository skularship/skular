<?php

use App\Enums\AdminRole;
use App\Filament\Resources\LandingAnnouncements\LandingAnnouncementResource;
use App\Filament\Resources\LandingAnnouncements\Pages\CreateLandingAnnouncement;
use App\Models\LandingAnnouncement;
use App\Models\User;
use App\Services\LandingAnnouncementService;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Create an admin user with an exact landing announcement permission set.
 *
 * @param  array<int, string>  $permissions
 */
function announcementAdmin(array $permissions): User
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

test('the landing page has no announcement bar while there is no active message', function () {
    LandingAnnouncement::factory()->inactive()->create(['message' => 'Pesan draf']);

    $this->get(route('home'))->assertOk()
        ->assertDontSee('data-test="landing-ticker"', false)
        ->assertDontSee('Pesan draf');
});

test('the bar rotates only active messages inside their time window, in admin order', function () {
    LandingAnnouncement::factory()->create(['message' => 'Pesan kedua', 'sort_order' => 2]);
    LandingAnnouncement::factory()->withLink('/faq', 'Baca FAQ')->create(['message' => 'Pesan pertama', 'sort_order' => 1]);
    LandingAnnouncement::factory()->create(['message' => 'Belum mulai', 'starts_at' => now()->addDay()]);
    LandingAnnouncement::factory()->create(['message' => 'Sudah lewat', 'ends_at' => now()->subMinute()]);
    LandingAnnouncement::factory()->inactive()->create(['message' => 'Dimatikan']);

    $response = $this->get(route('home'))->assertOk()
        ->assertSee('data-test="landing-ticker"', false)
        ->assertSeeInOrder(['Pesan pertama', 'Pesan kedua'])
        ->assertSee('Baca FAQ')
        ->assertSee('href="/faq"', false);

    foreach (['Belum mulai', 'Sudah lewat', 'Dimatikan'] as $hidden) {
        $response->assertDontSee($hidden);
    }
});

test('unsafe links are dropped and the message stays escaped', function () {
    LandingAnnouncement::factory()->withLink('javascript:alert(1)', 'Klik')->create(['message' => '<b>Promo</b>']);

    $this->get(route('home'))->assertOk()
        ->assertSee('&lt;b&gt;Promo&lt;/b&gt;', false)
        ->assertDontSee('javascript:alert(1)', false)
        ->assertDontSee('>Klik<', false);

    expect(LandingAnnouncementService::safeLink('https://skularship.com/event'))->toBe('https://skularship.com/event')
        ->and(LandingAnnouncementService::safeLink('/event'))->toBe('/event')
        ->and(LandingAnnouncementService::safeLink('#cek-kesiapan'))->toBe('#cek-kesiapan')
        ->and(LandingAnnouncementService::safeLink('//evil.example'))->toBeNull()
        ->and(LandingAnnouncementService::safeLink('data:text/html,hi'))->toBeNull();
});

test('a change in the admin shows on the landing page right away', function () {
    $announcement = LandingAnnouncement::factory()->create(['message' => 'Versi lama']);

    $this->get(route('home'))->assertSee('Versi lama');

    $announcement->update(['message' => 'Versi baru']);

    $this->get(route('home'))->assertSee('Versi baru')->assertDontSee('Versi lama');
});

test('a co-admin with the permissions can create an announcement', function () {
    $admin = announcementAdmin(['ViewAny:LandingAnnouncement', 'View:LandingAnnouncement', 'Create:LandingAnnouncement', 'Update:LandingAnnouncement']);

    $this->actingAs($admin)->get(LandingAnnouncementResource::getUrl('index'))->assertOk();

    Livewire::actingAs($admin)
        ->test(CreateLandingAnnouncement::class)
        ->fillForm([
            'message' => 'Kelas live esai hari Sabtu',
            'link_url' => '/event',
            'link_label' => 'Daftar kelas',
            'is_active' => true,
            'sort_order' => 1,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('landing_announcements', ['message' => 'Kelas live esai hari Sabtu', 'link_url' => '/event']);

    Livewire::actingAs($admin)
        ->test(CreateLandingAnnouncement::class)
        ->fillForm(['message' => 'Tautan aneh', 'link_url' => 'javascript:alert(1)', 'link_label' => 'Klik', 'is_active' => true, 'sort_order' => 0])
        ->call('create')
        ->assertHasFormErrors(['link_url' => 'regex']);
});

test('an admin without the permissions cannot open the announcement resource', function () {
    $admin = announcementAdmin(['ViewAny:Faq']);

    $this->actingAs($admin)->get(LandingAnnouncementResource::getUrl('index'))->assertForbidden();
    $this->actingAs($admin)->get(LandingAnnouncementResource::getUrl('create'))->assertForbidden();
});

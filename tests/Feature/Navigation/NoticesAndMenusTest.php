<?php

use App\Enums\AdminRole;
use App\Enums\NoticeCategory;
use App\Filament\Resources\Notices\NoticeResource;
use App\Filament\Resources\Notices\Pages\CreateNotice;
use App\Livewire\Notifications\Bell;
use App\Models\Notice;
use App\Models\Tryout;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create();
});

test('the bell counts live notices only and clears the badge when opened', function () {
    Notice::factory()->create(['title' => 'Promo akhir tahun', 'category' => NoticeCategory::Promo]);
    Notice::factory()->create(['title' => 'Belum tayang', 'starts_at' => now()->addDay()]);
    Notice::factory()->create(['title' => 'Sudah lewat', 'ends_at' => now()->subDay()]);
    Notice::factory()->create(['title' => 'Nonaktif', 'is_active' => false]);

    Livewire::actingAs($this->mentee)
        ->test(Bell::class)
        ->assertSeeHtml('data-test="notice-badge"')
        ->call('open')
        ->assertSee('Promo akhir tahun')
        ->assertDontSee('Belum tayang')
        ->assertDontSee('Sudah lewat')
        ->assertDontSee('Nonaktif')
        ->assertDontSeeHtml('data-test="notice-badge"');

    expect($this->mentee->fresh()->notices_seen_at)->not->toBeNull();

    Livewire::actingAs($this->mentee->fresh())->test(Bell::class)->assertDontSeeHtml('data-test="notice-badge"');
});

test('the bell drops unsafe links and shows an empty state', function () {
    Livewire::actingAs($this->mentee)->test(Bell::class)->call('open')->assertSeeHtml('data-test="notice-empty"');

    Notice::factory()->create(['title' => 'Tautan aneh', 'url' => 'javascript:alert(1)', 'cta_label' => 'Klik']);

    Livewire::actingAs($this->mentee)->test(Bell::class)->call('open')
        ->assertSee('Tautan aneh')
        ->assertDontSeeHtml('javascript:alert(1)');
});

test('the app shell has the new menus and the bell', function () {
    config(['pricing.enabled' => true]);

    $html = $this->actingAs($this->mentee)->get(route('dashboard'))->assertOk()->getContent();

    foreach (['daftar', 'beasiswa', 'latihan', 'game', 'toko', 'pengaturan'] as $key) {
        expect($html)->toContain('data-test="main-nav-'.$key.'"');
    }

    expect($html)->toContain('data-test="notice-bell"');
});

test('Toko stays hidden while Premium is switched off', function () {
    config(['pricing.enabled' => false]);

    $this->actingAs($this->mentee)->get(route('dashboard'))->assertOk()->assertDontSeeHtml('data-test="main-nav-toko"');
});

test('Latihan lists every practice with an example result', function () {
    // A Try Out card only links to its list once a Try Out of that exam exists.
    Tryout::factory()->withIeltsSections()->create();

    $this->actingAs($this->mentee)
        ->get(route('practice.index'))
        ->assertOk()
        ->assertSeeHtml('data-test="practice-tryout-ielts"')
        ->assertSeeHtml('data-test="practice-iq"')
        ->assertSeeHtml('data-test="practice-game"')
        ->assertSeeHtml('data-test="practice-khusus"')
        ->assertSee('Segera hadir')
        ->assertSee(route('tryout.index'))
        ->assertSee(route('iq.index'));
});

test('the game page loads its statements and needs a session', function () {
    $this->get(route('game.index'))->assertRedirect(route('login'));

    $this->actingAs($this->mentee)
        ->get(route('game.index'))
        ->assertOk()
        ->assertSeeHtml('data-test="game-play"')
        ->assertSee('Benar atau Mitos?')
        ->assertSee('IPK tinggi pasti bikin kamu lolos beasiswa.');
});

test('an admin product can publish a notice and unsafe links are refused', function () {
    $role = Role::findOrCreate(AdminRole::AdminProduct->value, 'web');
    $permissions = ['ViewAny:Notice', 'View:Notice', 'Create:Notice', 'Update:Notice'];

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role->syncPermissions($permissions);
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole($role);

    $this->actingAs($admin)->get(NoticeResource::getUrl('index'))->assertOk();

    Livewire::actingAs($admin)
        ->test(CreateNotice::class)
        ->fillForm(['category' => NoticeCategory::Feature->value, 'title' => 'Coba isi pengalaman pakai suara', 'url' => '/kenali-diri', 'cta_label' => 'Coba', 'is_active' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('notices', ['title' => 'Coba isi pengalaman pakai suara', 'category' => 'fitur']);

    Livewire::actingAs($admin)
        ->test(CreateNotice::class)
        ->fillForm(['category' => NoticeCategory::Info->value, 'title' => 'Aneh', 'url' => 'http://contoh.test', 'is_active' => true])
        ->call('create')
        ->assertHasFormErrors(['url']);
});

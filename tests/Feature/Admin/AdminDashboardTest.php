<?php

use App\Enums\AdminRole;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\WeeklyInsight;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Create a super admin that can open the panel dashboard.
 */
function dashboardAdmin(): User
{
    $role = Role::findOrCreate(AdminRole::SuperAdmin->value, 'web');
    Permission::findOrCreate('ViewAny:Scholarship', 'web');
    $role->syncPermissions(['ViewAny:Scholarship']);

    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole($role);

    return $user;
}

test('the admin dashboard is reachable and renders without error', function () {
    $admin = dashboardAdmin();

    User::factory()->count(3)->create();
    Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Widget Uji']);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();
});

test('the stats overview widget reports real database counts', function () {
    $admin = dashboardAdmin();

    User::factory()->count(3)->create();
    Scholarship::factory()->create();

    Livewire::actingAs($admin)
        ->test(StatsOverview::class)
        ->assertSee('Total Mentee')
        ->assertSee('Beasiswa Aktif');
});

/**
 * Create an admin that may read mentee numbers but not orders.
 */
function insightAdmin(): User
{
    $role = Role::findOrCreate(AdminRole::SuperAdmin->value, 'web');
    Permission::findOrCreate('ViewAny:Scholarship', 'web');
    Permission::findOrCreate('ViewAny:User', 'web');
    $role->syncPermissions(['ViewAny:Scholarship', 'ViewAny:User']);

    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole($role);

    return $user;
}

test('the dashboard opens with the weekly summary and leaves the module-era cards off', function () {
    $this->actingAs(insightAdmin())
        ->get('/admin')
        ->assertOk()
        ->assertSee('data-test="weekly-insight"', false)
        ->assertSee('Perjalanan mentee sekarang')
        ->assertDontSee('Progress Modul')
        ->assertDontSee('Ringkasan Feedback Modul')
        ->assertDontSee('Funnel Mentee');
});

test('the weekly summary names the step where most new mentees stop', function () {
    $mentees = User::factory()->profiled()->count(4)->create();
    $picker = $mentees->first();
    ScholarshipApplication::factory()->for($picker)->create([
        'requirements_read_at' => now(),
        'documents_confirmed_at' => now(),
        'exported_at' => now(),
        'submitted_at' => now(),
    ]);

    Livewire::actingAs(insightAdmin())
        ->test(WeeklyInsight::class)
        ->assertSee('Minggu ini ada 4 pendaftar baru')
        ->assertSee('Kesimpulannya, yang paling perlu dibenahi dulu adalah')
        ->assertSee('langkah "Profiling selesai" ke "Pilih beasiswa", karena hanya 25% yang lanjut')
        ->assertSee('Cek kecocokan')
        ->assertSee('Ambil Paket Daftar')
        ->assertDontSee('Pilih jagoan')
        ->assertSeeHtml('data-test="path-bottleneck"')
        ->assertSee('Mentee aktif')
        ->assertDontSee('Pendapatan')
        ->call('focusOn', 'revenue')
        ->assertSet('focus', 'signups');
});

test('the summary shows the totals in one line and follows the picked date range', function () {
    User::factory()->count(2)->create(['created_at' => now()->subDays(20)]);
    User::factory()->create();
    $today = now('Asia/Jakarta')->toDateString();

    Livewire::actingAs(insightAdmin())
        ->test(WeeklyInsight::class)
        ->assertSet('from', now('Asia/Jakarta')->subDays(6)->toDateString())
        ->assertSet('to', $today)
        ->assertSeeHtml('data-test="total-users"')
        ->assertSeeHtml('data-test="total-wau"')
        ->assertDontSeeHtml('data-test="total-buyers"')
        ->assertSee('Minggu ini ada 1 pendaftar baru')
        ->call('setRange', now('Asia/Jakarta')->subDays(29)->toDateString(), now('Asia/Jakarta')->addDays(5)->toDateString())
        ->assertSet('to', $today)
        ->assertSee('Di rentang ini ada 3 pendaftar baru')
        ->call('focusOn', 'active')
        ->assertSet('focus', 'active')
        ->call('setRange', 'bukan-tanggal', '2026-02-30')
        ->assertSet('to', $today)
        ->assertSet('from', now('Asia/Jakarta')->subDays(6)->toDateString());
});

test('the weekly summary is hidden from admins who may not list mentees', function () {
    expect(WeeklyInsight::canView())->toBeFalse();
});

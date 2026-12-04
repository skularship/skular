<?php

use App\Models\Module;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('the public landing page renders', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Skular');
});

test('every core mentee page renders with seeded demo data', function () {
    $this->seed(DatabaseSeeder::class);

    $mentee = User::query()->where('email', 'mentee.progress@skular.test')->firstOrFail();

    $this->actingAs($mentee)->get(route('profiling'))->assertOk()->assertSee('Profil Diri');
    $this->actingAs($mentee)->get(route('scholarships.index'))->assertOk()->assertSee('Pilihanku');
    $this->actingAs($mentee)->get(route('dashboard'))->assertOk()->assertSee('Langkah 1');
    $this->actingAs($mentee)->get(route('settings.hub'))->assertOk()->assertSee('Pengaturan');

    $module = Module::query()->ordered()->firstOrFail();

    $this->actingAs($mentee)->get(route('modules.show', $module))
        ->assertOk()
        ->assertSee($module->title);
});
